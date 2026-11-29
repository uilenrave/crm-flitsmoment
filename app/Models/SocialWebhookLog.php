<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialWebhookLog extends Model
{
    protected $fillable = [
        'account_id', 'event', 'payload', 'url', 'status_code', 'response', 'success', 'attempt',
    ];

    protected $casts = [
        'payload' => 'array',
        'success' => 'boolean',
    ];
}
