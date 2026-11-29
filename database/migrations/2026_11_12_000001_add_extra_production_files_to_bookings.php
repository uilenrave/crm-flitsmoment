<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Meerdere productie-ontwerpen per boeking (zelden gebruikt).
 *
 * Het primaire ontwerp blijft in production_file_path (ongewijzigd gedrag). Eventuele
 * extra ontwerpen komen in deze JSON-lijst: [{ path, name, at }]. Nullable, zodat
 * bestaande boekingen niks merken.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->json('extra_production_files')->nullable()->after('production_file_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('extra_production_files');
        });
    }
};
