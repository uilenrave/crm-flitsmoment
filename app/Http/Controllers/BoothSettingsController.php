<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BoothSession;
use App\Services\BoothSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Booth-instellingen per boeking en per account, en de export van achtergelaten gegevens. */
class BoothSettingsController extends Controller
{
    /** Instellingen die het formulier in de CRM zelf beheert. */
    private const FORM_KEYS = [
        'modes', 'gif', 'countdownFirst', 'countdownNext', 'allowRetake', 'autoPrintSeconds',
        'maxSheetsPerSession', 'maxSheetsPerEvent', 'shareQr', 'shareMail', 'guestsSeeGallery',
        'glam', 'aiPortrait', 'leadCapture', 'leadConsentText', 'startText', 'accent',
    ];

    /** Instellingen van één boeking; bewaard wordt alleen wat afwijkt van de standaard van het account. */
    public function updateBooking(Request $request, Booking $booking): RedirectResponse
    {
        $request->validate(['logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096']]);

        $base = array_merge(BoothSettings::DEFAULTS, BoothSettings::clean($booking->account->booth_defaults ?? []));
        $input = $request->all();
        // Leeg veld = geen maximum; dat is iets anders dan "niet ingevuld" bij de andere getallen.
        $noEventMax = ! $request->filled('maxSheetsPerEvent');
        $settings = BoothSettings::diff($input, $base);
        if ($noEventMax) {
            unset($settings['maxSheetsPerEvent']);
        }

        // Het formulier in de CRM toont niet alles; wat alleen op de booth in te stellen is
        // (enquête, AI, mail-template, fotovakken, …) mag door opslaan hier niet verdwijnen.
        $existing = BoothSettings::clean($booking->booth_settings ?? []);
        $settings = array_merge(array_diff_key($existing, array_flip(self::FORM_KEYS)), $settings);

        $update = ['booth_settings' => $settings ?: null];

        if ($request->boolean('remove_logo') && $booking->booth_logo_path) {
            Storage::disk('public')->delete($booking->booth_logo_path);
            $update['booth_logo_path'] = null;
        }
        if ($request->hasFile('logo')) {
            if ($booking->booth_logo_path) {
                Storage::disk('public')->delete($booking->booth_logo_path);
            }
            // Vaste, veilige bestandsnaam (de naam van de upload wordt niet gebruikt).
            $name = 'booth-logos/' . $booking->id . '-' . \Illuminate\Support\Str::random(8) . '.' . $request->file('logo')->extension();
            Storage::disk('public')->put($name, file_get_contents($request->file('logo')->getRealPath()));
            $update['booth_logo_path'] = $name;
        }

        $booking->update($update);

        return back()->with('success', 'Booth-instellingen opgeslagen. De booth neemt ze over bij de volgende synchronisatie.');
    }

    /** Standaard-instellingen voor alle boekingen van het account. */
    public function updateAccount(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $account  = auth()->user()->account;
        $settings = BoothSettings::diff($request->all(), BoothSettings::DEFAULTS);
        if (! $request->filled('maxSheetsPerEvent')) {
            unset($settings['maxSheetsPerEvent']);
        }
        $account->update(['booth_defaults' => $settings ?: null]);

        return back()->with('success', 'Standaard-instellingen voor de booths opgeslagen.');
    }

    /** CSV met wat gasten op de booth hebben ingevuld: naam, mailadres en de antwoorden op de enquête. */
    public function exportLeads(Booking $booking): StreamedResponse
    {
        $rows = BoothSession::where('booking_id', $booking->id)
            ->where(fn ($q) => $q->whereNotNull('lead_email')->orWhereNotNull('survey'))
            ->orderBy('taken_at')
            ->get(['lead_name', 'lead_email', 'lead_consent', 'survey', 'taken_at']);

        // Elke vraag die ooit gesteld is krijgt een kolom, in de volgorde waarin hij voorkwam.
        $questions = $rows->flatMap(fn ($r) => collect($r->survey ?? [])->pluck('label', 'id'))->all();

        return response()->streamDownload(function () use ($rows, $questions) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(['Tijdstip', 'Naam', 'E-mail', 'Toestemming'], array_values($questions)), ';');
            foreach ($rows as $row) {
                $answers = collect($row->survey ?? [])->pluck('answer', 'id');
                fputcsv($out, array_merge([
                    optional($row->taken_at)->setTimezone('Europe/Amsterdam')->format('d-m-Y H:i'),
                    $row->lead_name,
                    $row->lead_email,
                    $row->lead_email ? ($row->lead_consent ? 'ja' : 'nee') : '',
                ], array_map(fn ($id) => $answers[$id] ?? '', array_keys($questions))), ';');
            }
            fclose($out);
        }, "gegevens-{$booking->booking_number}.csv", ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Cijfers van een event op basis van wat de booth heeft geüpload. */
    public static function stats(Booking $booking): array
    {
        $sessions = BoothSession::where('booking_id', $booking->id)->get();

        $byHour = $sessions->filter(fn ($s) => $s->taken_at)
            ->groupBy(fn ($s) => $s->taken_at->copy()->setTimezone('Europe/Amsterdam')->format('H'))
            ->map->count()
            ->sortDesc();

        return [
            'sessions'   => $sessions->count(),
            'photos'     => $sessions->where('type', 'photo')->count(),
            'boomerangs' => $sessions->where('type', 'boomerang')->count(),
            'sheets'     => (int) $sessions->sum('sheets_printed'),
            'mails'      => $sessions->sum(fn ($s) => count($s->emails ?? [])),
            'leads'      => $sessions->whereNotNull('lead_email')->count(),
            'videos'     => $sessions->where('type', 'video')->count(),
            'gifs'       => $sessions->where('type', 'gif')->count(),
            'qr_views'   => (int) $sessions->sum('share_views'),
            'surveys'    => $sessions->filter(fn ($s) => ! empty($s->survey))->count(),
            'busiest'    => $byHour->isEmpty() ? null : $byHour->keys()->first() . ':00 (' . $byHour->first() . ' opnames)',
        ];
    }
}
