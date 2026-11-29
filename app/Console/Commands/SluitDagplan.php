<?php

namespace App\Console\Commands;

use App\Models\Task;
use Illuminate\Console\Command;

class SluitDagplan extends Command
{
    protected $signature   = 'dagplan:afsluiten';
    protected $description = 'Leegt het dagplan van gisteren: afgevinkte eruit, onafgemaakte terug in hun lijst';

    public function handle(): int
    {
        $vanDaarvoor = Task::withoutGlobalScopes()
            ->whereNotNull('planned_for')
            ->whereDate('planned_for', '<', now()->toDateString());

        $af        = (clone $vanDaarvoor)->whereNotNull('completed_at')->count();
        $blijven   = (clone $vanDaarvoor)->whereNull('completed_at')->count();

        // Beide gevallen: uit het plan. De afgevinkte staan daarna bij Klaar,
        // de onafgemaakte gewoon weer in hun eigen lijst.
        $vanDaarvoor->update(['planned_for' => null]);

        $this->info("Afgevinkt en opgeruimd: {$af}");
        $this->info("Terug in hun lijst: {$blijven}");

        return self::SUCCESS;
    }
}
