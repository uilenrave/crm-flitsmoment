<?php

namespace App\Http\Controllers;

use App\Models\BoothSession;

/**
 * Publieke pagina van één sessie: de link uit de QR-code of de deelmail van een gast.
 * Geen login; het deeltoken is de sleutel en geeft alleen toegang tot die ene sessie.
 */
class BoothShareController extends Controller
{
    public function show(string $token)
    {
        // Een onbekend token is meestal een sessie die nog niet geüpload is (booth zonder internet).
        $session = BoothSession::where('share_token', $token)->first();
        // Teller voor de statistieken: hoe vaak is de QR-code of mail-link gebruikt?
        rescue(fn () => $session?->increment('share_views'), null, false);

        return response()
            ->view('gallery.session', ['session' => $session, 'token' => $token], $session ? 200 : 202)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function file(string $token, string $name)
    {
        $session = BoothSession::where('share_token', $token)->firstOrFail();

        return self::serve($session, $name, request()->boolean('download'));
    }

    /** Stuurt één bestand van een sessie; alleen namen die echt bij de sessie horen. */
    public static function serve(BoothSession $session, string $name, bool $download = false)
    {
        abort_unless($session->hasFile($name), 404);

        $disk = BoothSession::disk();
        $path = $session->directory() . '/' . $name;
        abort_unless($disk->exists($path), 404);

        $headers = ['Cache-Control' => 'private, max-age=86400'];

        return $download
            ? $disk->download($path, "flitsmoment-{$session->session_id}-{$name}", $headers)
            : $disk->response($path, null, $headers);
    }
}
