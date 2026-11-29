<?php

namespace App\Models;

use App\Scopes\AccountScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    protected $fillable = [
        'account_id', 'name', 'category', 'description', 'price', 'stock', 'ignore_stock', 'is_active',
        'is_upsell', 'upsell_price', 'unit_names', 'hide_from_delivery', 'load_items',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'ignore_stock' => 'boolean',
        'is_upsell'    => 'boolean',
        'upsell_price' => 'decimal:2',
        'price'     => 'decimal:2',
        'unit_names'         => 'array',
        'hide_from_delivery' => 'boolean',
        'load_items'         => 'array',
    ];

    // Labels voor categorieën
    public static array $categoryLabels = [
        'photobooth'  => 'Photobooth',
        'background'  => 'Achtergrond',
        'prop_box'    => 'Kist met attributen',
        'extra'       => 'Extra',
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

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(PhotoboothIncident::class);
    }

    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(Lead::class, 'lead_assets')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::$categoryLabels[$this->category] ?? $this->category;
    }

    /**
     * De ingestelde naam van een photobooth-unit, of null als er geen naam is.
     * Booth-namen staan in unit_names als {unit_number: naam}.
     */
    public function boothName(?int $unit): ?string
    {
        if (! $unit) return null;
        $names = $this->unit_names ?? [];

        $name = $names[$unit] ?? $names[(string) $unit] ?? null;

        return is_string($name) && trim($name) !== '' ? trim($name) : null;
    }

    /**
     * Weergave-label voor een unit: de booth-naam indien ingesteld, anders "unit N".
     * Voor niet-unit-assets (unit = null) geeft dit null terug.
     */
    public function unitTag(?int $unit): ?string
    {
        if (! $unit) return null;

        return $this->boothName($unit) ?? ('unit ' . $unit);
    }

    /**
     * Het meeneem-lijstje van dit product (statief, verlengsnoer, …) als schone lijst strings.
     * Dit zijn géén assets — puur reminders voor de bezorger.
     *
     * @return array<int, string>
     */
    public function loadItems(): array
    {
        return collect($this->load_items ?? [])
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->values()
            ->all();
    }
}
