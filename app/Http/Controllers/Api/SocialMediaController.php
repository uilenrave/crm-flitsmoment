<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ChecklistPhoto;
use App\Models\SocialApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serveert checklist-foto's en productie-fotostrips in originele resolutie. Toegang via een
 * getekende URL (24u geldig) óf met het Sociana bearer-token.
 */
class SocialMediaController extends Controller
{
    /** Geeft het account-id als er geldig geautoriseerd is, anders abort 403. null = via signature. */
    private function authorize(Request $request): ?int
    {
        if ($request->hasValidSignature()) {
            return null;   // getekende URL — vertrouw de handtekening
        }

        if ($plain = $request->bearerToken()) {
            $token = SocialApiToken::where('token', SocialApiToken::hashToken($plain))
                ->whereNull('revoked_at')->first();
            if ($token) {
                return (int) $token->account_id;
            }
        }

        abort(403, 'Geen geldige handtekening of token.');
    }

    public function photo(Request $request, int $photo): StreamedResponse
    {
        $accountId = $this->authorize($request);

        $p = ChecklistPhoto::withoutGlobalScopes()->findOrFail($photo);
        abort_if($accountId !== null && (int) $p->account_id !== $accountId, 403);
        abort_unless(Storage::disk('public')->exists($p->path), 404);

        return Storage::disk('public')->response($p->path);
    }

    public function strip(Request $request, int $booking): StreamedResponse
    {
        $accountId = $this->authorize($request);

        $b = Booking::withoutGlobalScopes()->findOrFail($booking);
        abort_if($accountId !== null && (int) $b->account_id !== $accountId, 403);
        abort_if(! $b->production_file_path || ! Storage::disk('public')->exists($b->production_file_path), 404);

        return Storage::disk('public')->download($b->production_file_path, "fotostrip-{$b->booking_number}.png");
    }

    public function stripExtra(Request $request, int $booking, int $index): StreamedResponse
    {
        $accountId = $this->authorize($request);

        $b = Booking::withoutGlobalScopes()->findOrFail($booking);
        abort_if($accountId !== null && (int) $b->account_id !== $accountId, 403);

        $path = ((array) $b->extra_production_files)[$index]['path'] ?? null;
        abort_if(! $path || ! Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->download($path, "fotostrip-{$b->booking_number}-extra" . ($index + 1) . '.png');
    }
}
