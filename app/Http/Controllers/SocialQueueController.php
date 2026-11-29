<?php

namespace App\Http\Controllers;

use App\Jobs\SendSocianaWebhook;
use App\Models\Booking;
use App\Models\ChecklistPhoto;
use App\Models\SocialApiToken;
use App\Models\SocialPost;
use App\Models\SocialWebhookLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;

/**
 * Social-media overzicht: Insta-waardige foto's, Sociana-webhooklogs, API-token, boekingen die
 * op Sociana wachten en de aangeleverde posts.
 */
class SocialQueueController extends Controller
{
    private function accountId(): int
    {
        return (int) auth()->user()->account_id;
    }

    private function isAdmin(): bool
    {
        return auth()->user()->isAdmin();
    }

    public function index(): View
    {
        $accountId = $this->accountId();

        // Insta-waardige foto's gegroepeerd per boeking: alle foto's van één boeking = één post.
        $instaGroups = ChecklistPhoto::where('insta_worthy', true)
            ->with(['booking', 'uploadedBy'])
            ->latest()->get()
            ->groupBy('booking_id');

        // Boekingen die klaar-voor-social staan maar nog geen post hebben
        $waiting = Booking::whereNotNull('social_ready_at')
            ->whereDoesntHave('socialPosts')
            ->orderByDesc('social_ready_at')->limit(50)->get();

        $posts = SocialPost::with('booking')->latest()->limit(50)->get();

        $webhookLogs = SocialWebhookLog::where('account_id', $accountId)
            ->latest()->limit(15)->get();

        $tokens = SocialApiToken::where('account_id', $accountId)
            ->orderByRaw('revoked_at is null desc')->latest()->get();

        return view('social.index', compact('instaGroups', 'waiting', 'posts', 'webhookLogs', 'tokens'));
    }

    /** Markeer alle Insta-foto's van één boeking (= één post) als geplaatst, of terug. */
    public function togglePostedBooking(Booking $booking): RedirectResponse
    {
        $photos = ChecklistPhoto::where('booking_id', $booking->id)->where('insta_worthy', true)->get();
        $anyOpen = $photos->contains(fn ($p) => ! $p->posted_at);

        foreach ($photos as $p) {
            $p->posted_at = $anyOpen ? now() : null;
            $p->save();
        }

        return back()->with('success', $anyOpen ? 'Post gemarkeerd als geplaatst ✓' : 'Teruggezet naar wachtrij');
    }

    /** Testwebhook (synchroon zodat je direct het resultaat ziet). */
    public function testWebhook(): RedirectResponse
    {
        abort_unless($this->isAdmin(), 403);

        if (! config('services.sociana.webhook_url')) {
            return back()->with('error', 'SOCIANA_WEBHOOK_URL is nog niet ingevuld.');
        }

        try {
            SendSocianaWebhook::dispatchSync(['event' => 'test'], $this->accountId());
            return back()->with('success', 'Testwebhook verstuurd — bekijk het resultaat in de log hieronder.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Testwebhook mislukt: ' . $e->getMessage() . ' (zie log).');
        }
    }

    public function createToken(): RedirectResponse
    {
        abort_unless($this->isAdmin(), 403);

        $plain = Str::random(64);
        SocialApiToken::create([
            'account_id' => $this->accountId(),
            'name'       => 'Sociana ' . now()->format('d-m-Y'),
            'token'      => SocialApiToken::hashToken($plain),
        ]);

        return back()->with('new_social_token', $plain)
            ->with('success', 'Token aangemaakt — kopieer het nu, het wordt maar één keer getoond.');
    }

    public function revokeToken(int $token): RedirectResponse
    {
        abort_unless($this->isAdmin(), 403);

        $t = SocialApiToken::where('account_id', $this->accountId())->findOrFail($token);
        $t->update(['revoked_at' => now()]);

        return back()->with('success', 'Token ingetrokken.');
    }

    /** Admin reset van "klaar voor social" op een boeking. */
    public function resetSocialReady(Booking $booking): RedirectResponse
    {
        $booking->update(['social_ready_at' => null]);

        return back()->with('success', "Social-status van {$booking->booking_number} gereset.");
    }
}
