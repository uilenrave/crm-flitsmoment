<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Antwoorden op de enquête van de booth en hoe vaak de pagina van de gast (QR-code) is geopend. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booth_sessions', function (Blueprint $table) {
            $table->json('survey')->nullable();                       // [{id, label, answer}]
            $table->unsignedInteger('share_views')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('booth_sessions', fn (Blueprint $t) => $t->dropColumn(['survey', 'share_views']));
    }
};
