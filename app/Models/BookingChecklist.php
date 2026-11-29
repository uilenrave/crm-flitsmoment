<?php

namespace App\Models;

use App\Scopes\AccountScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingChecklist extends Model
{
    protected $fillable = [
        'account_id', 'booking_id', 'phase', 'checked_steps', 'note',
        'completed_at', 'completed_by_staff_id',
    ];

    protected $casts = [
        'checked_steps' => 'array',
        'completed_at'  => 'datetime',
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

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withoutGlobalScope(AccountScope::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'completed_by_staff_id')->withoutGlobalScope(AccountScope::class);
    }

    /** Aantal afgevinkte stappen. */
    public function checkedCount(): int
    {
        return count($this->checked_steps ?? []);
    }
}
