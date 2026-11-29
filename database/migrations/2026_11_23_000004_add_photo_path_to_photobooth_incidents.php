<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optionele foto bij een storing/schade-melding (bv. gemeld tijdens de ophaal-checklist).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photobooth_incidents', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('photobooth_incidents', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};
