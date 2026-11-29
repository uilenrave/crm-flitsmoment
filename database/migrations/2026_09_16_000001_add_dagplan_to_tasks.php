<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // 1-3-5: formaat van de taak — klein | middel | groot
            $table->string('size', 8)->default('klein')->after('type');

            // De dag waarop de taak in het dagplan (de balk bovenin) staat.
            // Leeg = niet ingepland. Wordt om 00:00 geleegd.
            $table->date('planned_for')->nullable()->after('snoozed_until');

            $table->index(['account_id', 'planned_for']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['account_id', 'planned_for']);
            $table->dropColumn(['size', 'planned_for']);
        });
    }
};
