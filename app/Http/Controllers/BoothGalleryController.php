<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BoothSession;
use App\Services\MailService;
use Illuminate\Http\RedirectResponse;

/** Eigen galerij (foto's van de eigen booth-software) vrijgeven aan de klant. */
class BoothGalleryController extends Controller
{
    /**
     * Zelfde gevolg als het invullen van een externe galerij-link: de boeking wordt afgerond en de
     * klant krijgt de mail "galerij staat klaar", nu met de link naar de eigen galerij.
     */
    public function release(Booking $booking): RedirectResponse
    {
        $count = BoothSession::where('booking_id', $booking->id)->whereNotNull('files')->count();
        if ($count === 0) {
            return back()->with('error', 'Er zijn nog geen opnames binnen van de booth.');
        }

        $token = $booking->gallery_token ?? \Illuminate\Support\Str::random(24);

        $booking->update([
            'gallery_token' => $token,
            'gallery_url'   => route('gallery.show', $token),
            'status'        => 'completed',
        ]);

        $mailed = $booking->customer_email
            && app(MailService::class)->send('customer_gallery_ready', $booking, $booking->customer_email);

        return back()->with('success', $mailed
            ? "Galerij vrijgegeven ({$count} opnames) en mail verstuurd naar {$booking->customer_email}."
            : "Galerij vrijgegeven ({$count} opnames). Er is geen mail verstuurd.");
    }
}
