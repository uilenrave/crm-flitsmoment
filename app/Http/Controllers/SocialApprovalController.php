<?php

namespace App\Http\Controllers;

use App\Jobs\SendSocianaWebhook;
use App\Models\SocialPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Login-loze akkoordpagina voor een social-post. De link is eenmalig (status verandert na actie)
 * en 14 dagen geldig. Akkoord/Afwijzen zijn POST's met CSRF — openen keurt niets goed.
 */
class SocialApprovalController extends Controller
{
    private function findPost(string $token): SocialPost
    {
        return SocialPost::withoutGlobalScopes()
            ->where('approval_token', $token)
            ->firstOrFail();
    }

    private function state(SocialPost $post): array
    {
        $expired = $post->created_at->lt(now()->subDays(14));
        $handled = in_array($post->status, ['goedgekeurd', 'afgewezen', 'gepubliceerd'], true);

        return [
            'expired'    => $expired,
            'handled'    => $handled,
            'actionable' => ! $expired && ! $handled,
        ];
    }

    public function show(string $token): View
    {
        $post  = $this->findPost($token);
        $media = collect($post->media ?? [])
            ->map(fn ($m) => Storage::disk('public')->url($m['path'] ?? ''))
            ->filter()->values();

        return view('social.approval', array_merge(
            ['post' => $post, 'media' => $media],
            $this->state($post),
        ));
    }

    public function approve(string $token): RedirectResponse
    {
        $post = $this->findPost($token);
        abort_unless($this->state($post)['actionable'], 410, 'Deze link is niet meer geldig.');

        $post->update(['status' => 'goedgekeurd', 'approved_at' => now()]);

        SendSocianaWebhook::dispatch([
            'event'          => 'post_approved',
            'post_id'        => $post->id,
            'booking_number' => $post->booking?->booking_number,
        ], $post->account_id);

        return redirect()->route('social.approval', $token)->with('success', 'Akkoord — de post wordt geplaatst. Bedankt!');
    }

    public function reject(Request $request, string $token): RedirectResponse
    {
        $post = $this->findPost($token);
        abort_unless($this->state($post)['actionable'], 410, 'Deze link is niet meer geldig.');

        $data = $request->validate(['comment' => ['nullable', 'string', 'max:2000']]);

        $post->update(['status' => 'afgewezen', 'reject_comment' => $data['comment'] ?? null]);

        SendSocianaWebhook::dispatch([
            'event'          => 'post_rejected',
            'post_id'        => $post->id,
            'booking_number' => $post->booking?->booking_number,
            'comment'        => $data['comment'] ?? '',
        ], $post->account_id);

        return redirect()->route('social.approval', $token)->with('success', 'Afgewezen — Sociana krijgt je opmerking door.');
    }
}
