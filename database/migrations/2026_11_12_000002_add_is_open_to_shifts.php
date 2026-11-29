<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Een shift kun je "openzetten voor personeel": medewerkers melden zich dan aan (shift_signups)
 * en de beheerder kiest wie de shift doet. Vervangt het losse per-rit openzetten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->boolean('is_open')->default(false)->after('start_manual');
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropColumn('is_open');
        });
    }
};
