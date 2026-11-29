<?php

namespace App\Models;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Eén opname van een gast, geüpload door een booth. Bewust GEEN AccountScope (wordt
 * machine-to-machine aangemaakt en publiek via een token getoond) — filter in beheer-queries
 * altijd zelf op account_id of booking_id.
 */
class BoothSession extends Model
{
    protected $fillable = [
        'account_id', 'booking_id', 'booth_token_id', 'session_id', 'share_token',
        'type', 'design_key', 'taken_at', 'files', 'emails',
        'sheets_printed', 'lead_name', 'lead_email', 'lead_consent',
        'ai_style', 'ai_status', 'ai_error', 'survey', 'share_views',
    ];

    protected $casts = [
        'taken_at' => 'datetime',
        'files'    => 'array',
        'emails'   => 'array',
        'sheets_printed' => 'integer',
        'lead_consent'   => 'boolean',
        'survey'         => 'array',
        'share_views'    => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withoutGlobalScopes();
    }

    /** Opslag van de galerij. Standaard de eigen server; via BOOTH_GALLERY_DISK om te zetten naar bv. R2. */
    public static function disk(): Filesystem
    {
        return Storage::disk(config('booth.gallery_disk', 'local'));
    }

    public function directory(): string
    {
        return "booth-gallery/{$this->booking_id}/{$this->session_id}";
    }

    /** Alle bestandsnamen van deze sessie (strip, losse foto's, animatie). */
    public function fileNames(): array
    {
        $files = is_array($this->files) ? $this->files : [];

        return array_values(array_filter(array_merge(
            [$files['strip'] ?? null],
            $files['photos'] ?? [],
            [$files['animation'] ?? null],
            [$files['ai'] ?? null],
        )));
    }

    public function hasFile(string $name): bool
    {
        return in_array($name, $this->fileNames(), true);
    }

    public function strip(): ?string
    {
        return $this->files['strip'] ?? null;
    }

    public function animation(): ?string
    {
        return $this->files['animation'] ?? null;
    }

    public function aiPortrait(): ?string
    {
        return $this->files['ai'] ?? null;
    }

    public function photos(): array
    {
        return $this->files['photos'] ?? [];
    }
}
