<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendSocianaWebhook;
use App\Models\Booking;
use App\Models\ChecklistPhoto;
use App\Models\SocialPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Read-only Sociana-API (bearer). Levert alleen publiceerbare gegevens — nooit e-mail, telefoon,
 * contactpersonen, adres, leverinstructies, prijzen of betalingen.
 */
class SocialApiController extends Controller
{
    private function accountId(Request $request): int
    {
        return (int) $request->attributes->get('social_account_id');
    }

    /** Eén boeking (op boekingsnummer, binnen het account van het token). */
    public function showBooking(Request $request, string $booking_number): JsonResponse
    {
        $booking = Booking::withoutGlobalScopes()
            ->where('account_id', $this->accountId($request))
            ->where('booking_number', $booking_number)
            ->with(['items.asset', 'account'])
            ->firstOrFail();

        return response()->json($this->bookingPayload($booking));
    }

    /** Vangnet: lijst van boekingsnummers die sinds een moment klaar-voor-social staan. */
    public function listBookings(Request $request): JsonResponse
    {
        $since = $request->query('social_ready_since');

        $q = Booking::withoutGlobalScopes()
            ->where('account_id', $this->accountId($request))
            ->whereNotNull('social_ready_at');

        if ($since) {
            $q->where('social_ready_at', '>=', \Illuminate\Support\Carbon::parse($since));
        }

        return response()->json([
            'booking_numbers' => $q->orderBy('social_ready_at')->pluck('booking_number'),
        ]);
    }

    /** Concept-post aanmaken (multipart met de bewerkte afbeeldingen van Sociana). */
    public function storePost(Request $request): JsonResponse
    {
        $data = $request->validate([
            'booking_number' => ['required', 'string'],
            'caption'        => ['nullable', 'string', 'max:5000'],
            'media'          => ['required', 'array', 'min:1'],
            'media.*'        => ['image', 'max:15360'],   // 15MB
        ]);

        $booking = Booking::withoutGlobalScopes()
            ->where('account_id', $this->accountId($request))
            ->where('booking_number', $data['booking_number'])
            ->firstOrFail();

        $media = [];
        foreach ($request->file('media') as $file) {
            $media[] = ['path' => $file->store('social/' . $booking->id, 'public')];
        }

        $post = SocialPost::create([
            'account_id'     => $booking->account_id,
            'booking_id'     => $booking->id,
            'caption'        => $data['caption'] ?? null,
            'media'          => $media,
            'status'         => 'concept',
            'approval_token' => Str::random(64),
        ]);

        return response()->json([
            'post_id'      => $post->id,
            'approval_url' => route('social.approval', $post->approval_token),
        ], 201);
    }

    /** Status / gepubliceerde links bijwerken (bv. nadat Sociana geplaatst heeft). */
    public function patchPost(Request $request, int $id): JsonResponse
    {
        $post = SocialPost::withoutGlobalScopes()
            ->where('account_id', $this->accountId($request))
            ->findOrFail($id);

        $data = $request->validate([
            'status'        => ['nullable', 'string', 'in:' . implode(',', SocialPost::STATUSES)],
            'instagram_url' => ['nullable', 'url', 'max:500'],
            'facebook_url'  => ['nullable', 'url', 'max:500'],
        ]);

        if (! empty($data['status'])) {
            $post->status = $data['status'];
            if ($data['status'] === 'gepubliceerd' && ! $post->published_at) {
                $post->published_at = now();
            }
        }
        if ($request->has('instagram_url')) $post->instagram_url = $data['instagram_url'];
        if ($request->has('facebook_url'))  $post->facebook_url = $data['facebook_url'];
        $post->save();

        return response()->json(['ok' => true, 'status' => $post->status]);
    }

    /** Publiceerbare payload van een boeking. */
    private function bookingPayload(Booking $booking): array
    {
        $signed = fn (string $name, array $params) => URL::temporarySignedRoute($name, now()->addDay(), $params);

        $setupPhotos = ChecklistPhoto::withoutGlobalScopes()
            ->where('booking_id', $booking->id)->where('phase', 'opbouw')
            ->orderBy('created_at')->get()
            ->map(fn ($p) => [
                'id'                    => $p->id,
                'url'                   => $signed('api.social.media.photo', ['photo' => $p->id]),
                'insta_worthy'          => (bool) $p->insta_worthy,
                'caption_text'          => $p->caption,
                'uploaded_by_first_name' => $p->uploadedBy ? Str::before($p->uploadedBy->name, ' ') : null,
                'created_at'            => $p->created_at?->toIso8601String(),
            ]);

        $feedback = \App\Models\BookingChecklist::withoutGlobalScopes()
            ->where('booking_id', $booking->id)->where('phase', 'ophalen')->value('note');

        $stripExtra = [];
        foreach ((array) $booking->extra_production_files as $i => $extra) {
            $stripExtra[] = $signed('api.social.media.strip-extra', ['booking' => $booking->id, 'index' => $i]);
        }

        return [
            'booking_number'   => $booking->booking_number,
            'customer_name'    => $booking->customer_name,
            'account'          => trim(str_ireplace('Flitsmoment', '', $booking->account?->name ?? '')) ?: $booking->account?->name,
            'type'             => $booking->booking_type === 'to_go' ? 'To Go' : 'Full Service',
            'event_date'       => $booking->event_date?->toDateString(),
            'event_time'       => $booking->event_start_time ? substr($booking->event_start_time, 0, 5) : null,
            'venue_name'       => $booking->event_location,
            'venue_city'       => $booking->event_city,
            'products'         => $booking->items->map(fn ($i) => $i->asset?->name)->filter()->unique()->values(),
            'client_instagram' => $booking->client_instagram,
            'social_allowed'   => (bool) $booking->social_allowed,
            'social_ready_at'  => $booking->social_ready_at?->toIso8601String(),
            'setup_photos'     => $setupPhotos,
            'driver_caption'   => $booking->social_caption,
            'driver_feedback'  => $feedback,
            'photo_strip'      => $booking->production_file_path ? $signed('api.social.media.strip', ['booking' => $booking->id]) : null,
            'photo_strip_extra' => $stripExtra,
        ];
    }
}
