<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bearer-token voor de Sociana-API. Bewust GEEN AccountScope (middleware zoekt zonder user).
 * Het platte token wordt nooit opgeslagen — alleen de sha256-hash.
 */
class SocialApiToken extends Model
{
    protected $fillable = ['account_id', 'name', 'token', 'last_used_at', 'revoked_at'];

    protected $hidden = ['token'];

    protected $casts = [
        'last_used_at' => 'datetime',
        'revoked_at'   => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
