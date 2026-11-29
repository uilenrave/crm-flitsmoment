<?php

namespace App\Models;

use App\Scopes\AccountScope;
use Illuminate\Database\Eloquent\Model;

class ChecklistStep extends Model
{
    public const PHASES = [
        'vertrek' => ['label' => 'Vertrek', 'icon' => '🚚', 'hint' => 'Bij het depot — heb je alles mee?'],
        'opbouw'  => ['label' => 'Opbouw',  'icon' => '🛠️', 'hint' => 'Aankomst & opbouwen op locatie'],
        'ophalen' => ['label' => 'Ophalen', 'icon' => '↩️', 'hint' => 'Afbouwen & netjes achterlaten'],
    ];

    protected $fillable = [
        'account_id', 'phase', 'label', 'icon', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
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
}
