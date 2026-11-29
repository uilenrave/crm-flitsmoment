<?php

namespace App\Models;

use App\Scopes\AccountScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPost extends Model
{
    public const STATUSES = ['concept', 'goedgekeurd', 'gepubliceerd', 'afgewezen'];

    protected $fillable = [
        'account_id', 'booking_id', 'caption', 'media', 'status',
        'approval_token', 'approved_at', 'published_at',
        'instagram_url', 'facebook_url', 'reject_comment',
    ];

    protected $hidden = ['approval_token'];

    protected $casts = [
        'media'        => 'array',
        'approved_at'  => 'datetime',
        'published_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withoutGlobalScope(AccountScope::class);
    }

    public function statusLabel(): string
    {
        return [
            'concept'      => '📝 Concept',
            'goedgekeurd'  => '✅ Goedgekeurd',
            'gepubliceerd' => '🚀 Gepubliceerd',
            'afgewezen'    => '✖️ Afgewezen',
        ][$this->status] ?? $this->status;
    }
}
