<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\BoothSession;
use Illuminate\Console\Command;

class BoothGalleryCleanup extends Command
{
    protected $signature = 'booth:gallery-cleanup {--dry-run : Alleen tonen wat er weg zou gaan}';

    protected $description = 'Ruimt galerijen op waarvan het event langer geleden is dan de bewaartermijn (config booth.gallery_retention_months).';

    public function handle(): int
    {
        $months = config('booth.gallery_retention_months');
        if (! $months) {
            $this->line('Geen bewaartermijn ingesteld — er wordt niets opgeruimd.');
            return self::SUCCESS;
        }

        $bookingIds = Booking::withoutGlobalScopes()
            ->whereDate('event_date', '<', now()->subMonths((int) $months)->toDateString())
            ->whereIn('id', BoothSession::query()->select('booking_id')->distinct())
            ->pluck('id');

        foreach ($bookingIds as $bookingId) {
            $count = BoothSession::where('booking_id', $bookingId)->count();
            $this->line(($this->option('dry-run') ? 'Zou opruimen' : 'Opgeruimd') . ": boeking {$bookingId}, {$count} opnames");

            if (! $this->option('dry-run')) {
                BoothSession::disk()->deleteDirectory("booth-gallery/{$bookingId}");
                BoothSession::where('booking_id', $bookingId)->delete();
            }
        }

        return self::SUCCESS;
    }
}
