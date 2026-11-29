<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * load_items: een vrij lijstje van dingen die bij dít product meegenomen moeten worden
 * (bijv. statief, verlengsnoer). Puur voor de laadlijst van de bezorger — deze items zijn
 * GEEN assets en worden nergens als voorraad/prijs geregistreerd.
 *
 * De eerder toegevoegde kolom `always_load` blijft staan (nooit direct droppen) maar wordt
 * niet meer gebruikt; die kan later in een aparte migratie weg.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->json('load_items')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('load_items');
        });
    }
};
