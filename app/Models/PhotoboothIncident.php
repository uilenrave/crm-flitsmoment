<?php

namespace App\Models;

use App\Scopes\AccountScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoboothIncident extends Model
{
    protected $fillable = [
        'account_id', 'asset_id', 'unit_number', 'shift_id',
        'reported_by_staff_id', 'occurred_on', 'note', 'photo_path', 'resolution', 'resolved',
    ];

    protected $casts = [
        'occurred_on' => 'date',
        'resolved'    => 'boolean',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new AccountScope());

        static::creating(function (self $model) {
            if (! $model->account_id) {
                $model->account_id = auth()->user()?->account_id;
            }
        });
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'reported_by_staff_id');
    }

    /** Leesbaar booth-label: "Naam — Boothnaam/unit N". */
    public function boothLabel(): string
    {
        $name = $this->asset?->name ?? 'Photobooth';
        $tag  = $this->unit_number ? ($this->asset?->unitTag($this->unit_number) ?? ('unit ' . $this->unit_number)) : null;

        return $tag ? "{$name} — {$tag}" : $name;
    }
}
