<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BoothSession;

class GalleryController extends Controller
{
    /**
     * Galerij van een boeking voor de klant. Heeft de eigen booth-software sessies geüpload,
     * dan toont de CRM die zelf; anders de externe galerij (gallery_url) zoals voorheen.
     */
    public function show(string $token)
    {
        $booking = $this->booking($token);

        // rescue(): de bestaande galerij (externe link) blijft werken, wat er ook met de booth-tabellen is.
        $sessions = rescue(fn () => BoothSession::where('booking_id', $booking->id)
            ->whereNotNull('files')
            ->orderBy('taken_at')
            ->get(), collect(), false);

        if ($sessions->isNotEmpty()) {
            return response()
                ->view('gallery.own', compact('booking', 'sessions', 'token'))
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        abort_unless($booking->gallery_url, 404);

        return view('gallery.show', compact('booking'));
    }

    /** Eén bestand uit de eigen galerij. */
    public function file(string $token, string $sessionId, string $name)
    {
        $booking = $this->booking($token);
        $session = BoothSession::where('booking_id', $booking->id)->where('session_id', $sessionId)->firstOrFail();

        return BoothShareController::serve($session, $name, request()->boolean('download'));
    }

    /** Alle foto's en animaties van het event in één zip. */
    public function zip(string $token)
    {
        $booking  = $this->booking($token);
        $sessions = BoothSession::where('booking_id', $booking->id)->whereNotNull('files')->orderBy('taken_at')->get();
        abort_if($sessions->isEmpty() || ! class_exists(\ZipArchive::class), 404);

        $disk = BoothSession::disk();
        $tmp  = tempnam(sys_get_temp_dir(), 'galerij');
        $zip  = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);

        foreach ($sessions as $i => $session) {
            $nr = str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            foreach ($session->fileNames() as $name) {
                $path = $session->directory() . '/' . $name;
                if ($disk->exists($path)) {
                    $zip->addFromString("{$nr}-{$name}", $disk->get($path));
                }
            }
        }
        $zip->close();

        return response()->download($tmp, "fotos-{$booking->booking_number}.zip")->deleteFileAfterSend();
    }

    /** Live diashow voor een tweede scherm of beamer: toont nieuwe opnames zodra ze binnen zijn. */
    public function live(string $token)
    {
        $booking = $this->booking($token);

        return response()->view('gallery.live', compact('booking', 'token'))->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** De beelden voor de diashow, nieuwste eerst. */
    public function liveData(string $token)
    {
        $booking = $this->booking($token);

        $items = BoothSession::where('booking_id', $booking->id)
            ->whereNotNull('files')
            ->orderByDesc('taken_at')
            ->limit(60)
            ->get()
            ->map(function (BoothSession $s) use ($token) {
                $name = $s->strip() ?: $s->animation();

                return $name ? [
                    'id'   => $s->session_id,
                    'kind' => $s->strip() ? 'image' : 'video',
                    'url'  => route('gallery.file', [$token, $s->session_id, $name]),
                ] : null;
            })
            ->filter()
            ->values();

        return response()->json(['items' => $items]);
    }

    private function booking(string $token): Booking
    {
        return Booking::withoutGlobalScopes()->where('gallery_token', $token)->firstOrFail();
    }
}
