<?php

namespace App\Services;

use App\Models\Booking;

/**
 * Instellingen van de booth-app voor één boeking. Drie lagen, de laatste wint:
 * vaste standaard (hier) → standaard van het account → instellingen van de boeking.
 * De booth krijgt het samengevoegde resultaat mee in de API (blok `booth` bij de boeking).
 */
class BoothSettings
{
    public const DEFAULTS = [
        'language'            => 'nl',        // taal van de gastschermen: nl | en
        'modes'               => ['photo'],   // photo | video | boomerang | gif
        'gif'                 => true,
        'countdownFirst'      => 5,
        'countdownNext'       => 3,
        'previewSeconds'      => 2,           // hoe lang de zojuist gemaakte foto blijft staan
        'videoSeconds'        => 10,          // lengte van een video-opname
        'blackWhite'          => false,
        'cameraIso'           => null,        // Canon op Manual: null = camera bepaalt zelf
        'cameraShutter'       => null,
        'cameraAperture'      => null,
        'aiEnabled'           => false,       // foto's via AI bewerken vóór ze in de strip komen
        'aiPrompt'            => '',
        'aiProvider'          => 'gemini',    // gemini | openai
        'surveyEnabled'       => false,
        'survey'              => [],          // [{id, type: open|short|choice|email, label, options[], required}]
        'sharePrint'          => true,        // gast mag printen
        'skipShareScreen'     => false,       // na de foto's meteen printen, zonder keuzescherm
        'mailSubject'         => '',          // leeg = standaardmail
        'mailHtml'            => '',
        'layouts'             => [],          // {ontwerp: [{x,y,w,h}]} — handmatig geplaatste fotovakken
        'autoPrintSeconds'    => 15,          // 0 = nooit vanzelf printen
        'maxSheetsPerSession' => 1,           // vellen 4x6; bij strips is één vel twee strips
        'maxSheetsPerEvent'   => null,        // null = geen maximum
        'allowRetake'         => true,
        'shareQr'             => true,
        'shareMail'           => true,
        'glam'                => false,       // verzachtend filter op de foto's
        'leadCapture'         => 'off',       // off | optional | required — naam en mailadres vragen
        'leadConsentText'     => 'Ik wil graag op de hoogte blijven.',
        'guestsSeeGallery'    => false,       // gasten mogen de hele galerij zien, niet alleen hun eigen opname
        'aiPortrait'          => false,       // gast kan een AI-portret laten maken
        'startText'           => 'Tik om te beginnen',
        'accent'              => '#ec4899',
    ];

    /** Maakt van formulier- of opgeslagen invoer een schone set; onbekende sleutels en onzin vallen weg. */
    public static function clean(array $in): array
    {
        $out = [];

        if (isset($in['language']) && in_array($in['language'], ['nl', 'en'], true)) {
            $out['language'] = $in['language'];
        }
        if (isset($in['aiProvider']) && in_array($in['aiProvider'], ['gemini', 'openai'], true)) {
            $out['aiProvider'] = $in['aiProvider'];
        }
        foreach (['cameraIso' => 20, 'cameraShutter' => 20, 'cameraAperture' => 20, 'aiPrompt' => 2000, 'mailSubject' => 150, 'mailHtml' => 30000] as $key => $max) {
            if (array_key_exists($key, $in) && is_string($in[$key])) {
                $out[$key] = mb_substr(trim($in[$key]), 0, $max);
            }
        }
        if (isset($in['survey']) && is_array($in['survey'])) {
            $out['survey'] = self::cleanSurvey($in['survey']);
        }
        if (isset($in['layouts']) && is_array($in['layouts'])) {
            $out['layouts'] = self::cleanLayouts($in['layouts']);
        }
        if (isset($in['modes']) && is_array($in['modes'])) {
            $modes = array_values(array_intersect(['photo', 'video', 'boomerang', 'gif'], $in['modes']));
            if ($modes) {
                $out['modes'] = $modes;
            }
        }
        foreach (['gif', 'allowRetake', 'shareQr', 'shareMail', 'glam', 'guestsSeeGallery', 'aiPortrait', 'blackWhite', 'aiEnabled', 'surveyEnabled', 'sharePrint', 'skipShareScreen'] as $key) {
            if (array_key_exists($key, $in) && $in[$key] !== null && $in[$key] !== '') {
                $out[$key] = filter_var($in[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }
        foreach (['previewSeconds' => [0, 10], 'videoSeconds' => [3, 30], 'countdownFirst' => [1, 15], 'countdownNext' => [1, 15], 'autoPrintSeconds' => [0, 120], 'maxSheetsPerSession' => [1, 10], 'maxSheetsPerEvent' => [0, 100000]] as $key => [$min, $max]) {
            if (isset($in[$key]) && is_numeric($in[$key])) {
                $out[$key] = max($min, min($max, (int) $in[$key]));
            }
        }
        if (isset($in['leadCapture']) && in_array($in['leadCapture'], ['off', 'optional', 'required'], true)) {
            $out['leadCapture'] = $in['leadCapture'];
        }
        foreach (['leadConsentText' => 200, 'startText' => 60] as $key => $max) {
            if (isset($in[$key]) && trim((string) $in[$key]) !== '') {
                $out[$key] = mb_substr(trim((string) $in[$key]), 0, $max);
            }
        }
        if (isset($in['accent']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $in['accent'])) {
            $out['accent'] = strtolower($in['accent']);
        }

        return $out;
    }

    /** Vragen van de enquête: alleen bekende soorten, begrensde teksten, hooguit tien vragen. */
    public static function cleanSurvey(array $questions): array
    {
        $out = [];
        foreach (array_slice(array_values($questions), 0, 10) as $i => $q) {
            if (! is_array($q) || ! in_array($q['type'] ?? null, ['open', 'short', 'choice', 'email'], true)) {
                continue;
            }
            $label = mb_substr(trim((string) ($q['label'] ?? '')), 0, 150);
            if ($label === '') {
                continue;
            }
            $options = [];
            if ($q['type'] === 'choice') {
                foreach (array_slice((array) ($q['options'] ?? []), 0, 8) as $option) {
                    $option = mb_substr(trim((string) $option), 0, 60);
                    if ($option !== '') {
                        $options[] = $option;
                    }
                }
                if (count($options) < 2) {
                    continue; // een keuzevraag zonder keuzes is geen vraag
                }
            }
            $out[] = [
                'id'       => preg_replace('/[^a-z0-9]/', '', strtolower((string) ($q['id'] ?? ''))) ?: 'v' . ($i + 1),
                'type'     => $q['type'],
                'label'    => $label,
                'options'  => $options,
                'required' => filter_var($q['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $out;
    }

    /** Handmatig geplaatste fotovakken per ontwerp, als fracties (0–1) van het ontwerp. */
    public static function cleanLayouts(array $layouts): array
    {
        $out = [];
        foreach (array_slice($layouts, 0, 12, true) as $key => $holes) {
            if (! is_array($holes) || ! preg_match('/^[A-Za-z0-9_\-]{1,40}$/', (string) $key)) {
                continue;
            }
            $clean = [];
            foreach (array_slice(array_values($holes), 0, 12) as $h) {
                if (! is_array($h) || ! isset($h['x'], $h['y'], $h['w'], $h['h'])) {
                    continue;
                }
                $x = max(0, min(1, (float) $h['x']));
                $y = max(0, min(1, (float) $h['y']));
                $w = max(0.02, min(1 - $x, (float) $h['w']));
                $hh = max(0.02, min(1 - $y, (float) $h['h']));
                $clean[] = ['x' => round($x, 4), 'y' => round($y, 4), 'w' => round($w, 4), 'h' => round($hh, 4)];
            }
            if ($clean) {
                $out[(string) $key] = $clean;
            }
        }

        return $out;
    }

    /** Wat de booth voor deze boeking moet doen. */
    public static function effective(Booking $booking): array
    {
        $account = is_array($booking->account?->booth_defaults) ? $booking->account->booth_defaults : [];
        $own     = is_array($booking->booth_settings) ? $booking->booth_settings : [];

        return array_merge(self::DEFAULTS, self::clean($account), self::clean($own));
    }

    /** Alleen bewaren wat afwijkt van de laag eronder, zodat een latere wijziging van de standaard doorwerkt. */
    public static function diff(array $submitted, array $base): array
    {
        $clean = self::clean($submitted);

        return array_filter($clean, fn ($value, $key) => ! array_key_exists($key, $base) || $base[$key] !== $value, ARRAY_FILTER_USE_BOTH);
    }
}
