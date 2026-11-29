<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Mail\BoothShareMail;
use App\Models\BoothRelease;
use App\Models\BoothSession;
use App\Models\BoothToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\BoothFleetService;
use App\Services\BoothSettings;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class BoothApiController extends Controller
{
    /** GET /api/booth/bookings — aankomende bevestigde klussen voor het account van het token. */
    public function bookings(Request $request): JsonResponse
    {
        /** @var BoothToken $booth */
        $booth = $request->attributes->get('booth');

        // Datumvenster
        $from = $this->parseFrom($request->query('from'));
        $days = (int) $request->query('days', 14);
        $days = max(1, min(90, $days));                 // hard afkappen op 90
        $to   = $from->copy()->addDays($days);

        // BELANGRIJK: expliciet zonder global scopes + zelf op account_id filteren.
        // Zonder ingelogde user voegt AccountScope niets toe → anders lekken alle accounts.
        $query = Booking::withoutGlobalScopes()
            ->where('account_id', $booth->account_id)
            ->where('status', 'confirmed')
            ->whereBetween('event_date', [$from->toDateString(), $to->toDateString()])
            ->with(['items', 'account'])
            ->orderBy('event_date');

        $unit = $request->query('unit');
        if ($unit !== null && $unit !== '') {
            $query->whereHas('items', fn ($q) => $q->where('unit_number', (int) $unit));
        }

        $data = $query->get()->map(fn (Booking $b) => $this->transform($b))->all();

        return response()->json(['data' => $data]);
    }

    /** GET /api/booth/bookings/{id}/production-file — het productiebestand (overlay-PNG) van een boeking van dit account. */
    public function productionFile(Request $request, int $id, ?int $index = null)
    {
        /** @var BoothToken $booth */
        $booth = $request->attributes->get('booth');

        $booking = Booking::withoutGlobalScopes()
            ->where('account_id', $booth->account_id)
            ->whereKey($id)
            ->firstOrFail();

        // Zonder index het hoofdontwerp, met index een van de extra ontwerpen.
        $path = $index === null
            ? $booking->production_file_path
            : (((array) $booking->extra_production_files)[$index]['path'] ?? null);

        $disk = Storage::disk('public');
        abort_if(! $path || ! $disk->exists($path), 404, 'Geen productiebestand beschikbaar.');

        return $disk->response($path);
    }

    /**
     * Ontwerpen van een boeking in vaste volgorde. 'key' is stabiel per bestand, zodat de booth
     * weet wat hij al heeft: 'main' voor het hoofdontwerp, 'extra-N' voor de extra's.
     */
    private function designs(Booking $b): array
    {
        $designs = [];

        if ($b->production_file_path) {
            $designs[] = [
                'key'        => 'main',
                'name'       => null,
                'updated_at' => optional($b->production_file_at)->toIso8601String(),
                'url'        => URL::to("/api/booth/bookings/{$b->id}/production-file"),
            ];
        }

        foreach ((array) $b->extra_production_files as $index => $extra) {
            if (empty($extra['path'])) {
                continue;
            }
            $designs[] = [
                'key'        => "extra-{$index}",
                'name'       => $extra['name'] ?? null,
                // Het pad zit in de versie: een vervangen bestand op dezelfde plek wordt zo opnieuw opgehaald.
                'updated_at' => ($extra['at'] ?? '') . '|' . md5($extra['path']),
                'url'        => URL::to("/api/booth/bookings/{$b->id}/production-file/{$index}"),
            ];
        }

        return $designs;
    }

    /**
     * POST /api/booth/sessions — een booth uploadt een opname (strip, losse foto's, animatie) en
     * eventueel mailadressen van de gast. Herhalen mag: dezelfde sessie wordt bijgewerkt, niet dubbel
     * aangemaakt. Zonder bestanden kan een booth zo ook later nog een mailadres toevoegen.
     */
    public function storeSession(Request $request): JsonResponse
    {
        /** @var BoothToken $booth */
        $booth = $request->attributes->get('booth');

        $data = $request->validate([
            'booking_id'  => ['required', 'integer'],
            'session_id'  => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9._\-]+$/'],
            'share_token' => ['required', 'string', 'regex:/^[A-Za-z0-9]{16,40}$/'],
            'type'        => ['required', Rule::in(['photo', 'boomerang', 'video', 'gif'])],
            'survey'      => ['nullable', 'string', 'max:20000'],
            'design_key'  => ['nullable', 'string', 'max:40'],
            'taken_at'    => ['nullable', 'date'],
            'strip'       => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:8192'],
            'photos'      => ['nullable', 'array', 'max:12'],
            'photos.*'    => ['file', 'mimes:jpg,jpeg', 'max:8192'],
            'animation'   => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:20480'],
            'ai_style'          => ['nullable', Rule::in(array_keys(config('booth.ai_styles', [])))],
            'sheets_printed'    => ['nullable', 'integer', 'min:0', 'max:1000'],
            'lead_name'         => ['nullable', 'string', 'max:150'],
            'lead_email'        => ['nullable', 'email', 'max:150'],
            'lead_consent'      => ['nullable', 'boolean'],
            'emails'      => ['nullable', 'array', 'max:5'],
            'emails.*'    => ['email', 'max:150'],
        ]);

        $booking = Booking::withoutGlobalScopes()
            ->where('account_id', $booth->account_id)
            ->whereKey($data['booking_id'])
            ->firstOrFail();

        $session = BoothSession::firstOrNew(['booking_id' => $booking->id, 'session_id' => $data['session_id']]);

        // Een deeltoken hoort bij precies één sessie.
        $taken = BoothSession::where('share_token', $data['share_token'])
            ->when($session->exists, fn ($q) => $q->whereKeyNot($session->id))
            ->exists();
        abort_if($taken, 409, 'Deeltoken is al in gebruik.');

        $session->fill([
            'account_id'     => $booking->account_id,
            'booth_token_id' => $booth->id,
            'share_token'    => $data['share_token'],
            'type'           => $data['type'],
            'design_key'     => $data['design_key'] ?? null,
            'taken_at'       => $data['taken_at'] ?? now(),
        ]);
        // Antwoorden op de enquête (JSON): alleen bekende velden bewaren.
        if (! empty($data['survey']) && is_array($answers = json_decode($data['survey'], true))) {
            $session->survey = collect($answers)->take(10)->map(fn ($a) => [
                'id'     => mb_substr((string) ($a['id'] ?? ''), 0, 20),
                'label'  => mb_substr((string) ($a['label'] ?? ''), 0, 150),
                'answer' => mb_substr(is_array($a['answer'] ?? null) ? implode(', ', $a['answer']) : (string) ($a['answer'] ?? ''), 0, 1000),
            ])->values()->all();
        }
        // Statistiek en achtergelaten gegevens: alleen overschrijven als de booth ze meestuurt.
        foreach (['sheets_printed', 'lead_name', 'lead_email', 'lead_consent'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $session->{$field} = $data[$field];
            }
        }

        // Bestanden krijgen vaste, veilige namen; de naam van de booth wordt niet gebruikt.
        $disk  = BoothSession::disk();
        $files = is_array($session->files) ? $session->files : [];
        $dir   = $session->directory();

        if ($request->hasFile('strip')) {
            $files['strip'] = 'strip.' . ($request->file('strip')->extension() === 'png' ? 'png' : 'jpg');
            $disk->putFileAs($dir, $request->file('strip'), $files['strip']);
        }
        if ($request->hasFile('photos')) {
            $files['photos'] = [];
            foreach (array_values($request->file('photos')) as $i => $photo) {
                $name = 'foto-' . ($i + 1) . '.jpg';
                $disk->putFileAs($dir, $photo, $name);
                $files['photos'][] = $name;
            }
        }
        if ($request->hasFile('animation')) {
            $files['animation'] = 'animatie.' . ($request->file('animation')->getMimeType() === 'video/webm' ? 'webm' : 'mp4');
            $disk->putFileAs($dir, $request->file('animation'), $files['animation']);
        }
        $session->files = $files ?: null;

        // AI-portret aanvragen: alleen als de boeking het toestaat, er een foto is en het nog niet loopt.
        if (! empty($data['ai_style']) && ! $session->ai_status && ! empty($files['photos'])
            && BoothSettings::effective($booking->loadMissing('account'))['aiPortrait']) {
            $session->ai_style  = $data['ai_style'];
            $session->ai_status = 'pending';
        }

        // Mailadressen samenvoegen; wie al gemaild is krijgt geen tweede mail.
        $emails = collect($session->emails ?? [])->keyBy(fn ($e) => strtolower($e['email']));
        foreach ($data['emails'] ?? [] as $email) {
            $emails->put(strtolower($email), $emails->get(strtolower($email)) ?? ['email' => $email, 'mailed_at' => null]);
        }
        $session->emails = $emails->isEmpty() ? null : $emails->values()->all();
        $session->save();

        if (! $booking->gallery_token) {
            $booking->forceFill(['gallery_token' => \Illuminate\Support\Str::random(24)])->saveQuietly();
        }

        $this->mailGuests($session);

        return response()->json(['data' => [
            'id'        => $session->id,
            'share_url' => route('booth-share.show', $session->share_token),
            'gallery_url' => route('gallery.show', $booking->gallery_token),
            'files'     => count($session->fileNames()),
        ]], $session->wasRecentlyCreated ? 201 : 200);
    }

    /** Stuurt de deelmail naar adressen die hem nog niet kregen — pas als er iets te zien is. */
    private function mailGuests(BoothSession $session): void
    {
        if (! $session->fileNames() || ! $session->emails) {
            return;
        }

        $emails = $session->emails;
        foreach ($emails as $i => $entry) {
            if (! empty($entry['mailed_at'])) {
                continue;
            }
            try {
                Mail::to($entry['email'])->send(new BoothShareMail($session));
                $emails[$i]['mailed_at'] = now()->toIso8601String();
            } catch (\Throwable $e) {
                // Mislukt de mail, dan probeert de volgende upload van deze sessie het opnieuw.
                Log::warning('Booth-deelmail niet verzonden: ' . $e->getMessage(), ['session' => $session->id]);
            }
        }
        $session->forceFill(['emails' => $emails])->save();
    }

    /**
     * PUT /api/booth/bookings/{id}/settings — de booth bewaart wat in het instellingenmenu is
     * ingesteld. Bewaard wordt alleen wat afwijkt van de standaard van het account.
     */
    public function saveSettings(Request $request, int $id): JsonResponse
    {
        $booth   = $request->attributes->get('booth');
        $booking = Booking::withoutGlobalScopes()->with('account')->where('account_id', $booth->account_id)->whereKey($id)->firstOrFail();

        $data = $request->validate(['settings' => ['required', 'array']]);
        $base = array_merge(BoothSettings::DEFAULTS, BoothSettings::clean($booking->account->booth_defaults ?? []));

        $booking->forceFill(['booth_settings' => BoothSettings::diff($data['settings'], $base) ?: null])->saveQuietly();

        return response()->json(['data' => ['booth' => BoothSettings::effective($booking->fresh()->load('account'))]]);
    }

    /** GET /api/booth/bookings/{id}/stats — cijfers van het event, inclusief hoe vaak de QR-links zijn geopend. */
    public function stats(Request $request, int $id): JsonResponse
    {
        $booth   = $request->attributes->get('booth');
        $booking = Booking::withoutGlobalScopes()->where('account_id', $booth->account_id)->whereKey($id)->firstOrFail();

        return response()->json(['data' => \App\Http\Controllers\BoothSettingsController::stats($booking)]);
    }

    /**
     * POST /api/booth/ai — bewerkt één foto met AI en geeft het resultaat direct terug, zodat de booth
     * het in de strip kan zetten. Prompt en dienst komen uit de instellingen van de boeking; de booth
     * kan dus niet zomaar iets anders laten maken. Elke aanroep kost geld bij de beelddienst.
     */
    public function aiPhoto(Request $request, \App\Services\ImageGeneration\ImageGenerationManager $images)
    {
        $booth = $request->attributes->get('booth');
        $data  = $request->validate([
            'booking_id' => ['required', 'integer'],
            'photo'      => ['required', 'file', 'mimes:jpg,jpeg', 'max:8192'],
        ]);

        $booking  = Booking::withoutGlobalScopes()->with('account')->where('account_id', $booth->account_id)->whereKey($data['booking_id'])->firstOrFail();
        $settings = BoothSettings::effective($booking);
        abort_unless($settings['aiEnabled'] && trim($settings['aiPrompt']) !== '', 403, 'AI-foto staat niet aan voor dit event.');

        // De beelddienst leest de foto als bestand; de tijdelijke upload heeft geen extensie.
        $tmp = tempnam(sys_get_temp_dir(), 'boothai') . '.jpg';
        try {
            copy($request->file('photo')->getRealPath(), $tmp);
            set_time_limit(90);
            $image = $images->driver($settings['aiProvider'])->generate($settings['aiPrompt'], [$tmp]);

            return response($image->binary, 200, ['Content-Type' => $image->mimeType]);
        } catch (\Throwable $e) {
            Log::warning('Booth AI-foto mislukt: ' . $e->getMessage(), ['booking' => $booking->id]);

            return response()->json(['message' => 'AI-foto mislukt.'], 502);
        } finally {
            @unlink($tmp);
        }
    }

    /** GET /api/booth/bookings/{id}/logo — het logo voor het startscherm van de booth. */
    public function logo(Request $request, int $id)
    {
        $booth   = $request->attributes->get('booth');
        $booking = Booking::withoutGlobalScopes()->where('account_id', $booth->account_id)->whereKey($id)->firstOrFail();
        $disk    = Storage::disk('public');

        abort_if(! $booking->booth_logo_path || ! $disk->exists($booking->booth_logo_path), 404);

        return $disk->response($booking->booth_logo_path);
    }

    /** GET /api/booth/config — identiteit, updatekanaal + of updaten nu mag, en functieschakelaars. */
    public function config(Request $request): JsonResponse
    {
        /** @var BoothToken $booth */
        $booth = $request->attributes->get('booth');
        $booth->loadMissing(['asset', 'account']);

        return response()->json(['data' => $booth->deviceConfig()]);
    }

    /**
     * POST /api/booth/heartbeat — de booth meldt versie + status en krijgt de actuele config terug.
     * Een zelftest die van goed naar fout gaat wordt als gebeurtenis vastgelegd (en gemaild).
     */
    public function heartbeat(Request $request, BoothFleetService $fleet): JsonResponse
    {
        /** @var BoothToken $booth */
        $booth = $request->attributes->get('booth');
        $booth->loadMissing(['asset', 'account']);

        $data = $request->validate([
            'app_version'     => ['required', 'string', 'max:30'],
            'selftest'        => ['nullable', 'array'],
            'selftest.*'      => ['boolean'],
            'prints_total'    => ['nullable', 'integer', 'min:0'],
            'diagnostics'     => ['nullable', 'array'],
            'media_remaining' => ['nullable', 'integer', 'min:0'],
            'disk_free_gb'    => ['nullable', 'numeric', 'min:0'],
        ]);

        $selftest   = $data['selftest'] ?? null;
        $selftestOk = $selftest === null ? null : ! in_array(false, array_map('boolval', $selftest), true);
        $wasOk      = $booth->selftest_ok;

        $booth->forceFill([
            'app_version'       => $data['app_version'],
            'last_heartbeat_at' => now(),
            'selftest_ok'       => $selftestOk,
            'last_status'       => [
                'selftest'        => $selftest,
                'media_remaining' => $data['media_remaining'] ?? null,
                'disk_free_gb'    => $data['disk_free_gb'] ?? null,
                'diagnostics'     => $this->cappedDiagnostics($data['diagnostics'] ?? null),
            ],
            'prints_total'      => $data['prints_total'] ?? $booth->prints_total,
        ])->save();

        if ($selftestOk === false && $wasOk !== false) {
            $failed = implode(', ', array_keys(array_filter($selftest, fn ($ok) => ! $ok)));
            $fleet->recordEvent($booth, 'selftest_failed', "Gefaald: {$failed}", $data['app_version'], ['selftest' => $selftest]);
        }

        return response()->json(['data' => $booth->deviceConfig()]);
    }

    /** Diagnose (printers, logregels) alleen bewaren als die klein genoeg is; anders een korte melding. */
    private function cappedDiagnostics(?array $diagnostics): ?array
    {
        if ($diagnostics === null) {
            return null;
        }

        return strlen(json_encode($diagnostics)) <= 40000
            ? $diagnostics
            : ['error' => 'Diagnose te groot, niet opgeslagen.'];
    }

    /**
     * GET /api/booth/update/latest.yml — de updatefeed. De CRM bepaalt welke versie deze booth
     * hoort te draaien (vastgezet of nieuwste van het kanaal) en geeft die terug in het formaat
     * van electron-updater.
     */
    public function updateFeed(Request $request, ?string $version = null)
    {
        /** @var BoothToken $booth */
        $booth = $request->attributes->get('booth');

        // Met een versie in de URL vraagt de booth om precies die versie (automatische rollback).
        $release = $version
            ? BoothRelease::where('version', $version)->first()
            : $booth->targetRelease();

        abort_if(! $release, 404, 'Geen versie beschikbaar.');

        return response($release->toUpdateYml(), 200, ['Content-Type' => 'text/yaml; charset=utf-8']);
    }

    /** GET /api/booth/update/files/{filename} — de installer van een geregistreerde versie. */
    public function updateFile(Request $request, string $filename)
    {
        $release = BoothRelease::where('filename', $filename)->firstOrFail();
        $disk    = Storage::disk('local');

        abort_if(! $disk->exists($release->storagePath()), 404, 'Installer ontbreekt op de server.');

        return $disk->download($release->storagePath(), $release->filename);
    }

    /** POST /api/booth/events — de booth meldt een gebeurtenis (update geslaagd/mislukt, rollback, …). */
    public function event(Request $request, BoothFleetService $fleet): JsonResponse
    {
        /** @var BoothToken $booth */
        $booth = $request->attributes->get('booth');
        $booth->loadMissing(['asset', 'account']);

        $data = $request->validate([
            'type'        => ['required', Rule::in(array_keys(config('booth.events')))],
            'message'     => ['nullable', 'string', 'max:2000'],
            'app_version' => ['nullable', 'string', 'max:30'],
        ]);

        if (! empty($data['app_version'])) {
            $booth->forceFill(['app_version' => $data['app_version']])->save();
        }

        $event = $fleet->recordEvent($booth, $data['type'], $data['message'] ?? null, $data['app_version'] ?? null);

        return response()->json(['data' => ['id' => $event->id]], 201);
    }

    private function parseFrom(?string $raw): Carbon
    {
        if (! $raw) {
            return Carbon::today();
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $raw)->startOfDay();
        } catch (\Throwable $e) {
            return Carbon::today();
        }
    }

    private function transform(Booking $b): array
    {
        $units = $b->items
            ->pluck('unit_number')
            ->reject(fn ($u) => $u === null)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'id'              => $b->id,
            'booking_number'  => $b->booking_number,
            'customer_name'   => $b->customer_name,
            'event_date'      => optional($b->event_date)->toDateString(),
            'event_location'  => $b->event_location,
            'units'           => array_map('intval', $units),
            'gallery_token'   => $b->gallery_token,
            'strip'           => [
                'status'          => $b->strip_status,           // mag null zijn
                'format'          => $b->strip_format,
                'template_id'     => $b->strip_template_id,
                'design_url'      => $this->absoluteUrl($b->strip_design_url),
                'design_filename' => $this->designFilename($b),
            ],
            // Het print-klare overlay-bestand (PNG met transparante fotovakken) dat de booth laadt.
            'production'      => [
                'available'  => (bool) $b->production_file_path,
                'updated_at' => optional($b->production_file_at)->toIso8601String(),
                'url'        => $b->production_file_path ? URL::to("/api/booth/bookings/{$b->id}/production-file") : null,
            ],
            // Alle ontwerpen waaruit de gast kan kiezen: het hoofdontwerp plus de extra productiebestanden.
            'designs'         => $this->designs($b),
            // Instellingen voor de booth-app (standaard → account → boeking), plus het logo.
            'booth'           => BoothSettings::effective($b) + [
                'aiStyles' => collect(config('booth.ai_styles', []))->map(fn ($s, $key) => ['key' => $key, 'label' => $s['label']])->values()->all(),
                'logo' => $b->booth_logo_path
                    ? ['url' => URL::to("/api/booth/bookings/{$b->id}/logo"), 'updated_at' => md5($b->booth_logo_path)]
                    : null,
            ],
        ];
    }

    /** Maak van een opgeslagen ontwerp-URL/pad een absolute URL; externe URL's blijven ongemoeid. */
    private function absoluteUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        return URL::to($url);
    }

    /** Bestandsnaam uit het laatste strip_designs-item dat matcht met strip_design_url, anders basename. */
    private function designFilename(Booking $b): ?string
    {
        if (! $b->strip_design_url) {
            return null;
        }
        $designs = collect($b->strip_designs ?? []);
        $match = $designs->reverse()->first(fn ($d) => ($d['url'] ?? null) === $b->strip_design_url);
        if ($match && ! empty($match['filename'])) {
            return $match['filename'];
        }
        $path = parse_url($b->strip_design_url, PHP_URL_PATH) ?: $b->strip_design_url;
        return basename($path);
    }
}
