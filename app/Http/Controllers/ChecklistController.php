<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingChecklist;
use App\Models\ChecklistPhoto;
use App\Models\ChecklistStep;
use App\Models\PhotoboothIncident;
use App\Models\Shift;
use App\Models\Staff;
use App\Scopes\AccountScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Bezorger-checklist (login-loos, token-beveiligd). Per boeking drie fases:
 * vertrek → opbouw → ophalen, met foto's, storingen en feedback. Snel & mobiel.
 */
class ChecklistController extends Controller
{
    private function resolveStaff(string $token): Staff
    {
        $staff = Staff::withoutGlobalScopes()->where('public_token', $token)->firstOrFail();
        abort_if(! $staff->is_active, 403, 'Deze medewerkerspagina is niet meer actief.');

        return $staff;
    }

    /** De boeking moet aan een shift/rit van deze medewerker hangen (via de bridge-velden). */
    private function bookingForStaff(Staff $staff, int $bookingId): Booking
    {
        $booking = Booking::withoutGlobalScopes()
            ->where('account_id', $staff->account_id)
            ->findOrFail($bookingId);

        $isAssigned = in_array($staff->id, [
            $booking->delivery_staff_id, $booking->delivery_staff_id_2,
            $booking->pickup_staff_id, $booking->pickup_staff_id_2,
        ], true);

        abort_unless($isAssigned, 403, 'Deze boeking staat niet op jouw planning.');

        return $booking;
    }

    /** Actieve stappen per fase, voor dit account. */
    private function stepsByPhase(int $accountId)
    {
        return ChecklistStep::withoutGlobalScopes()
            ->where('account_id', $accountId)
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->groupBy('phase');
    }

    public function show(string $token, int $booking): View
    {
        $staff   = $this->resolveStaff($token);
        $booking = $this->bookingForStaff($staff, $booking);

        $stepsByPhase = $this->stepsByPhase($staff->account_id);

        $checklists = BookingChecklist::withoutGlobalScopes()
            ->where('booking_id', $booking->id)->get()->keyBy('phase');

        $photos = ChecklistPhoto::withoutGlobalScopes()
            ->where('booking_id', $booking->id)->latest()->get()->groupBy('phase');

        $booths = $this->bookingBooths($booking);

        return view('staff.checklist', compact('staff', 'booking', 'stepsByPhase', 'checklists', 'photos', 'booths'));
    }

    /** Eén stap aan/uitvinken (AJAX). */
    public function toggleStep(Request $request, string $token, int $booking): JsonResponse
    {
        $staff   = $this->resolveStaff($token);
        $booking = $this->bookingForStaff($staff, $booking);

        $data = $request->validate([
            'phase'   => ['required', 'string', 'in:' . implode(',', array_keys(ChecklistStep::PHASES))],
            'step_id' => ['required', 'integer'],
            'checked' => ['required', 'boolean'],
        ]);

        $cl = $this->checklistFor($booking, $data['phase']);
        $checked = collect($cl->checked_steps ?? []);

        if ($data['checked']) {
            $checked = $checked->push($data['step_id'])->unique()->values();
        } else {
            $checked = $checked->reject(fn ($id) => (int) $id === (int) $data['step_id'])->values();
        }
        $cl->checked_steps = $checked->all();

        // Fase afgerond als alle actieve stappen zijn afgevinkt
        $activeIds = $this->stepsByPhase($staff->account_id)->get($data['phase'], collect())->pluck('id');
        $allDone   = $activeIds->isNotEmpty() && $activeIds->diff($checked)->isEmpty();
        $cl->completed_at          = $allDone ? now() : null;
        $cl->completed_by_staff_id = $allDone ? $staff->id : null;
        $cl->save();

        return response()->json([
            'ok'        => true,
            'checked'   => $checked->all(),
            'completed' => (bool) $allDone,
        ]);
    }

    /** Feedback / notitie bij een fase opslaan. */
    public function saveNote(Request $request, string $token, int $booking): RedirectResponse
    {
        $staff   = $this->resolveStaff($token);
        $booking = $this->bookingForStaff($staff, $booking);

        $data = $request->validate([
            'phase' => ['required', 'string', 'in:' . implode(',', array_keys(ChecklistStep::PHASES))],
            'note'  => ['nullable', 'string', 'max:2000'],
        ]);

        $cl = $this->checklistFor($booking, $data['phase']);
        $cl->note = $data['note'];
        $cl->save();

        return back()->with('success', 'Opgeslagen ✓');
    }

    /** Eén of meerdere foto's uploaden bij opbouw/ophalen. */
    public function uploadPhoto(Request $request, string $token, int $booking): RedirectResponse
    {
        $staff   = $this->resolveStaff($token);
        $booking = $this->bookingForStaff($staff, $booking);

        $data = $request->validate([
            'phase'        => ['required', 'string', 'in:opbouw,ophalen'],
            'photo'        => ['nullable', 'image', 'max:12288'],   // enkel (12MB)
            'photos'       => ['nullable', 'array'],
            'photos.*'     => ['image', 'max:12288'],               // meerdere
            'insta_worthy' => ['nullable', 'boolean'],
            'caption'      => ['nullable', 'string', 'max:1000'],
        ]);

        $files = collect($request->file('photos') ?? [])
            ->push($request->file('photo'))
            ->filter();

        if ($files->isEmpty()) {
            return back()->with('error', 'Geen foto gekozen.');
        }

        foreach ($files as $file) {
            ChecklistPhoto::create([
                'account_id'           => $booking->account_id,
                'booking_id'           => $booking->id,
                'phase'                => $data['phase'],
                'path'                 => $file->store('checklist/' . $booking->id, 'public'),
                'insta_worthy'         => (bool) ($data['insta_worthy'] ?? false),
                'caption'              => $data['caption'] ?? null,
                'uploaded_by_staff_id' => $staff->id,
            ]);
        }

        $n = $files->count();
        return back()->with('success', $n === 1 ? 'Foto toegevoegd 📸' : "{$n} foto's toegevoegd 📸");
    }

    /** "Klaar, stuur naar social": markeer de boeking en trigger de Sociana-webhook (eenmalig). */
    public function markSocialReady(string $token, int $booking): RedirectResponse
    {
        $staff   = $this->resolveStaff($token);
        $booking = $this->bookingForStaff($staff, $booking);

        if (! $booking->social_allowed) {
            return back()->with('error', 'Social media staat uit voor deze boeking.');
        }
        if ($booking->social_ready_at) {
            return back()->with('success', 'Al naar social gestuurd ✓');
        }

        $hasInsta = ChecklistPhoto::withoutGlobalScopes()
            ->where('booking_id', $booking->id)->where('phase', 'opbouw')
            ->where('insta_worthy', true)->exists();

        if (! $hasInsta) {
            return back()->with('error', 'Markeer eerst minstens één opbouw-foto als Insta-waardig.');
        }

        $booking->update(['social_ready_at' => now()]);

        \App\Jobs\SendSocianaWebhook::dispatch([
            'event'          => 'setup_completed',
            'booking_number' => $booking->booking_number,
            'booking_id'     => $booking->id,
            'sent_at'        => now()->toIso8601String(),
        ], $booking->account_id);

        return back()->with('success', '📸 Naar social gestuurd — bedankt!');
    }

    /** Eén bijschrift voor de hele social-post opslaan (AJAX). */
    public function saveSocialCaption(Request $request, string $token, int $booking): JsonResponse
    {
        $staff   = $this->resolveStaff($token);
        $booking = $this->bookingForStaff($staff, $booking);

        $data = $request->validate(['caption' => ['nullable', 'string', 'max:3000']]);
        $booking->update(['social_caption' => $data['caption']]);

        return response()->json(['ok' => true]);
    }

    /** Insta-vink of bijschrift bijwerken (AJAX). */
    public function updatePhoto(Request $request, string $token, int $photo): JsonResponse
    {
        $staff = $this->resolveStaff($token);
        $p = ChecklistPhoto::withoutGlobalScopes()
            ->where('account_id', $staff->account_id)->findOrFail($photo);

        $data = $request->validate([
            'insta_worthy' => ['nullable', 'boolean'],
            'caption'      => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->has('insta_worthy')) $p->insta_worthy = (bool) $data['insta_worthy'];
        if ($request->has('caption'))      $p->caption = $data['caption'];
        $p->save();

        return response()->json(['ok' => true, 'insta_worthy' => $p->insta_worthy, 'caption' => $p->caption]);
    }

    public function deletePhoto(string $token, int $photo): RedirectResponse
    {
        $staff = $this->resolveStaff($token);
        $p = ChecklistPhoto::withoutGlobalScopes()
            ->where('account_id', $staff->account_id)->findOrFail($photo);

        Storage::disk('public')->delete($p->path);
        $p->delete();

        return back()->with('success', 'Foto verwijderd');
    }

    /** Storing/schade melden vanuit de checklist → bestaande storingenlog. */
    public function reportStoring(Request $request, string $token, int $booking): RedirectResponse
    {
        $staff   = $this->resolveStaff($token);
        $booking = $this->bookingForStaff($staff, $booking);

        $data = $request->validate([
            'booth'  => ['required', 'string'],   // "assetId:unit"
            'note'   => ['required', 'string', 'max:2000'],
            'photo'  => ['nullable', 'image', 'max:12288'],
        ]);

        [$assetId, $unit] = array_pad(explode(':', $data['booth']), 2, null);

        // Geen (geldige) booth aan deze boeking → leg de melding vast als notitie bij de ophaal-fase
        if (! $assetId) {
            $cl = $this->checklistFor($booking, 'ophalen');
            $cl->note = trim(($cl->note ? $cl->note . "\n" : '') . '⚠️ Storing/schade: ' . $data['note']);
            $cl->save();

            return back()->with('success', 'Melding vastgelegd ⚠️ — bedankt!');
        }

        // Shift van deze medewerker waar deze boeking in zit (voor de koppeling)
        $shiftId = Shift::withoutGlobalScope('account')
            ->where('account_id', $staff->account_id)
            ->where(fn ($q) => $q->where('staff_id', $staff->id)->orWhere('staff_id_2', $staff->id))
            ->whereHas('jobs', fn ($q) => $q->where('booking_id', $booking->id))
            ->value('id');

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('checklist/' . $booking->id . '/storingen', 'public');
        }

        PhotoboothIncident::create([
            'account_id'           => $booking->account_id,
            'asset_id'             => (int) $assetId,
            'unit_number'          => $unit !== null ? (int) $unit : null,
            'shift_id'             => $shiftId,
            'reported_by_staff_id' => $staff->id,
            'occurred_on'          => ($booking->event_date ?? now())->format('Y-m-d'),
            'note'                 => $data['note'],
            'photo_path'           => $photoPath,
            'resolved'             => false,
        ]);

        return back()->with('success', 'Storing gemeld ⚠️ — bedankt!');
    }

    /** Bestaande checklist voor boeking+fase ophalen of aanmaken (met expliciete account_id). */
    private function checklistFor(Booking $booking, string $phase): BookingChecklist
    {
        return BookingChecklist::withoutGlobalScopes()->firstOrNew([
            'booking_id' => $booking->id,
            'phase'      => $phase,
        ])->fill(['account_id' => $booking->account_id]);
    }

    /** Photobooth-booths van deze boeking: "assetId:unit" => label. */
    private function bookingBooths(Booking $booking): array
    {
        $booking->loadMissing('items.asset');
        $booths = [];
        foreach ($booking->items as $item) {
            $asset = $item->asset;
            if (! $asset || $asset->category !== 'photobooth') continue;
            $unit = $item->unit_number;
            if ($unit) {
                $booths[$asset->id . ':' . $unit] = $asset->unitTag($unit)
                    ? $asset->name . ' — ' . $asset->unitTag($unit)
                    : $asset->name . ' (unit ' . $unit . ')';
            } else {
                $booths[$asset->id . ':'] = $asset->name;
            }
        }

        return $booths;
    }
}
