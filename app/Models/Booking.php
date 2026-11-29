<?php

namespace App\Models;

use App\Scopes\AccountScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Booking extends Model
{
    /**
     * Actieve fotostrip-statussen in vaste volgorde. Let op: de DB-enum bevat óók de legacy
     * waarde 'waiting_input' (nooit droppen), maar de code produceert die niet meer — bestaande
     * rijen zijn gemigreerd naar 'awaiting_customer_design'. Gebruik stripStatusLabel() voor
     * weergave zodat een eventuele achtergebleven legacy-waarde toch netjes rendert.
     */
    public const STRIP_STATUS_LABELS = [
        'awaiting_customer_design' => '📨 Wachten op klant',
        'customer_self_designing' => '✍️ Klant ontwerpt zelf',
        'designing'                => '🎨 Wij ontwerpen',
        'review'                   => '👀 Ter beoordeling',
        'accepted'                 => '✅ Goedgekeurd',
        'ready'                    => '🎉 Klaar voor productie',
    ];

    public const STRIP_STATUS_COLORS = [
        'awaiting_customer_design' => ['bg' => '#fef3c7', 'text' => '#92400e'],
        'customer_self_designing' => ['bg' => '#e0e7ff', 'text' => '#3730a3'],
        'designing'                => ['bg' => '#dbeafe', 'text' => '#1e40af'],
        'review'                   => ['bg' => '#f3e8ff', 'text' => '#6b21a8'],
        'accepted'                 => ['bg' => '#dcfce7', 'text' => '#15803d'],
        'ready'                    => ['bg' => '#d1fae5', 'text' => '#065f46'],
    ];

    /** Statuslabel met legacy-fallback: 'waiting_input' → zelfde als 'awaiting_customer_design'. */
    public static function stripStatusLabel(?string $status): ?string
    {
        if ($status === 'waiting_input') {
            $status = 'awaiting_customer_design';
        }

        return $status ? (self::STRIP_STATUS_LABELS[$status] ?? $status) : null;
    }

    /** Kleuren (bg/text) voor een status, met dezelfde legacy-fallback. */
    public static function stripStatusColor(?string $status): array
    {
        if ($status === 'waiting_input') {
            $status = 'awaiting_customer_design';
        }

        return self::STRIP_STATUS_COLORS[$status] ?? ['bg' => '#f1f5f9', 'text' => '#475569'];
    }

    protected $fillable = [
        'account_id', 'lead_id', 'offer_id',
        'booking_number', 'booking_type',
        'customer_name', 'customer_email', 'customer_phone', 'customer_type', 'company_name', 'payment_method',
        'event_date', 'event_end_date', 'is_multi_day', 'event_start_time', 'event_end_time',
        'delivery_at', 'pickup_at',
        'customer_pickup_at', 'customer_return_at', 'customer_pickup_approved',
        'proposed_return_time', 'proposed_return_status',
        'event_location', 'event_address', 'event_postcode', 'event_city',
        'latitude', 'longitude', 'in_ze_zone', 'ze_zone_name', 'ze_checked_at',
        'event_notes',
        'delivery_instructions', 'delivery_instructions_images',
        'strip_status', 'strip_design_url', 'strip_notes', 'strip_feedback', 'strip_feedback_at', 'strip_version', 'strip_comments', 'strip_designs', 'strip_intake_data', 'strip_format', 'strip_design_method', 'strip_self_tool', 'strip_template_id', 'gallery_url', 'gallery_token',
        'production_file_path', 'production_file_at', 'extra_production_files',
        'social_allowed', 'client_instagram', 'social_caption', 'social_ready_at',
        'booth_settings', 'booth_logo_path',
        'base_price', 'total_price', 'amount_total',
        'status', 'payment_status', 'public_token', 'portal_enabled', 'hide_prices', 'gallery_skipped',
        'confirmed_at', 'cancelled_at', 'completed_at',
        'eboekhouden_invoice_id', 'eboekhouden_invoice_number', 'eboekhouden_status', 'eboekhouden_synced_at', 'eboekhouden_relation_id', 'eboekhouden_skip_invoice', 'extra_invoices', 'eboekhouden_pay_url',
        'moneymonk_invoice_number',
        'intake_data', 'intake_current_step', 'intake_completed', 'intake_completed_at',
        'strip_format', 'pickup_preference', 'pickup_contact_person', 'pickup_contact_time',
        'location_contact_type', 'location_contact_name', 'location_contact_phone', 'location_contact_email',
        'pending_change', 'pending_change_token',
        'review_mail_sent_at',
        'delivery_staff_id', 'pickup_staff_id', 'delivery_staff_id_2', 'pickup_staff_id_2', 'delivery_open', 'pickup_open',
    ];

    protected $casts = [
        'event_date'          => 'date',
        'event_end_date'      => 'date',
        'is_multi_day'        => 'boolean',
        'delivery_at'         => 'datetime',
        'pickup_at'           => 'datetime',
        'customer_pickup_at'       => 'datetime',
        'customer_return_at'       => 'datetime',
        'customer_pickup_approved' => 'boolean',
        'production_file_at'  => 'datetime',
        'portal_enabled'      => 'boolean',
        'delivery_open'       => 'boolean',
        'pickup_open'         => 'boolean',
        'hide_prices'         => 'boolean',
        'gallery_skipped'     => 'boolean',
        'confirmed_at'        => 'datetime',
        'cancelled_at'        => 'datetime',
        'completed_at'        => 'datetime',
        'strip_feedback_at'   => 'datetime',
        'eboekhouden_synced_at' => 'datetime',
        'extra_invoices'        => 'array',
        'intake_data'           => 'array',
        'pending_change'        => 'array',
        'strip_comments'        => 'array',
        'strip_designs'         => 'array',
        'strip_intake_data'     => 'array',
        'delivery_instructions_images' => 'array',
        'extra_production_files' => 'array',
        'social_allowed'         => 'boolean',
        'social_ready_at'        => 'datetime',
        'booth_settings'         => 'array',
        'intake_completed'      => 'boolean',
        'in_ze_zone'            => 'boolean',
        'ze_checked_at'         => 'datetime',
        'intake_completed_at'   => 'datetime',
        'review_mail_sent_at'   => 'datetime',
        'base_price'          => 'decimal:2',
        'total_price'         => 'decimal:2',
        'amount_total'        => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new AccountScope());

        static::creating(function (self $model) {
            if (! $model->account_id) {
                $model->account_id = auth()->user()?->account_id;
            }
            if (! $model->booking_number) {
                $model->booking_number = static::generateBookingNumber($model->account_id);
            }
            if (! $model->public_token) {
                $model->public_token = Str::random(48);
            }
        });

        // Auto-set is_multi_day based on event_end_date
        static::saving(function (self $model) {
            if ($model->event_end_date && $model->event_date) {
                $model->is_multi_day = $model->event_date->diffInDays($model->event_end_date) > 0;
            } else {
                $model->is_multi_day = false;
            }
        });
    }

    public static function generateBookingNumber(int $accountId): string
    {
        return DB::transaction(function () use ($accountId) {
            // lockForUpdate() voorkomt race conditions bij gelijktijdige boekingen
            $account     = Account::lockForUpdate()->find($accountId);
            $currentYear = (int) date('Y');
            $shortYear   = date('y'); // bijv. "26"

            // Reset sequence als het een nieuw jaar is
            if ($account->booking_sequence_year !== $currentYear) {
                $account->booking_sequence      = 0;
                $account->booking_sequence_year = $currentYear;
            }

            $account->booking_sequence += 1;
            $account->saveQuietly();

            return $shortYear . '-' . str_pad($account->booking_sequence, 3, '0', STR_PAD_LEFT);
        });
    }

    /** Zet telefoonnummer om naar WhatsApp-formaat (+31...) */
    public function getWhatsappNumberAttribute(): ?string
    {
        if (! $this->customer_phone) return null;

        $nr = preg_replace('/\D/', '', $this->customer_phone);

        if (str_starts_with($nr, '00')) {
            $nr = '+' . substr($nr, 2);
        } elseif (str_starts_with($nr, '0')) {
            $nr = '+31' . substr($nr, 1);
        } elseif (! str_starts_with($nr, '+')) {
            $nr = '+' . $nr;
        }

        return $nr;
    }

    /** Calculate duration in days for multi-day bookings */
    public function getEventDurationDaysAttribute(): int
    {
        if (! $this->event_end_date || ! $this->event_date) {
            return 1;
        }

        return $this->event_date->diffInDays($this->event_end_date) + 1;
    }

    /** Get human-readable duration format */
    public function getDurationFormattedAttribute(): string
    {
        $days = $this->event_duration_days;

        if ($days === 1) {
            return '1 dag';
        }

        return "{$days} dagen";
    }

    /** Bereken openstaand bedrag (total_price - betaald) */
    public function getAmountDueAttribute(): float
    {
        // Geannuleerd/terugbetaald → nooit iets te betalen
        if (in_array($this->payment_status, ['cancelled', 'refunded'])) {
            return 0.0;
        }

        $betaald = $this->payments()
            ->where('status', 'paid')
            ->sum('amount');

        // Geen echte betalingen geregistreerd → respecteer een handmatige "betaald"-status
        if ($betaald <= 0) {
            return $this->payment_status === 'paid' ? 0.0 : (float) $this->total_price;
        }

        // Er is daadwerkelijk betaald → toon altijd het échte verschil. Zo wordt het
        // restant na het ophogen van de prijs vanzelf weer opeisbaar in de portal,
        // ook als de boeking eerder volledig op "betaald" stond.
        return max(0, (float) $this->total_price - (float) $betaald);
    }

    /** Should the intake form be shown in the portal? */
    public function getShowIntakeAttribute(): bool
    {
        return $this->status === 'confirmed'
            && !$this->intake_completed
            && $this->event_date
            && $this->event_date->isFuture();
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withoutGlobalScope(AccountScope::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class)->withoutGlobalScope(AccountScope::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->withoutGlobalScope(AccountScope::class);
    }

    public function designSession(): HasOne
    {
        return $this->hasOne(DesignSession::class)->withoutGlobalScope(AccountScope::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    /**
     * Alle productie-ontwerpen als nette lijst: eerst het primaire (production_file_path),
     * daarna de extra ontwerpen. Elk item: ['path','name','at','primary','index'].
     * Voor extra ontwerpen is 'index' de positie in extra_production_files (voor download/verwijderen).
     *
     * @return array<int, array{path:string,name:?string,at:mixed,primary:bool,index:?int}>
     */
    public function productionDesigns(): array
    {
        $designs = [];

        if ($this->production_file_path) {
            $designs[] = [
                'path'    => $this->production_file_path,
                'name'    => null,
                'at'      => $this->production_file_at,
                'primary' => true,
                'index'   => null,
            ];
        }

        foreach ((array) $this->extra_production_files as $i => $extra) {
            if (empty($extra['path'])) continue;
            $designs[] = [
                'path'    => $extra['path'],
                'name'    => $extra['name'] ?? null,
                'at'      => $extra['at'] ?? null,
                'primary' => false,
                'index'   => $i,
            ];
        }

        return $designs;
    }

    public function deliveryStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'delivery_staff_id')->withoutGlobalScope(AccountScope::class);
    }

    public function pickupStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'pickup_staff_id')->withoutGlobalScope(AccountScope::class);
    }

    public function deliveryStaff2(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'delivery_staff_id_2')->withoutGlobalScope(AccountScope::class);
    }

    public function pickupStaff2(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'pickup_staff_id_2')->withoutGlobalScope(AccountScope::class);
    }

    public function shiftJobs(): HasMany
    {
        return $this->hasMany(ShiftJob::class);
    }

    public function rideSignups(): HasMany
    {
        return $this->hasMany(RideSignup::class)->withoutGlobalScope(AccountScope::class);
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(BookingChecklist::class)->withoutGlobalScope(AccountScope::class);
    }

    public function checklistPhotos(): HasMany
    {
        return $this->hasMany(ChecklistPhoto::class)->withoutGlobalScope(AccountScope::class);
    }

    public function socialPosts(): HasMany
    {
        return $this->hasMany(SocialPost::class)->withoutGlobalScope(AccountScope::class);
    }

    public function stripTemplate(): BelongsTo
    {
        return $this->belongsTo(StripTemplate::class, 'strip_template_id')->withoutGlobalScope(AccountScope::class);
    }
}
