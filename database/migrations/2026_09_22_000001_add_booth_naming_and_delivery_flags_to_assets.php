<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additief & non-destructief:
 *  - unit_names: JSON-map {unit_number: naam} per photobooth-asset (booth-namen).
 *    Bestaande boekingen blijven via (asset_id, unit_number) gekoppeld; dit is puur een naam-lookup.
 *  - hide_from_delivery: asset niet tonen in de laadlijst van de bezorger (bv. Reiskosten).
 *  - always_load: asset altijd tonen in elke bezorging/afgifte-laadlijst (bv. statief, verlengsnoer).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->json('unit_names')->nullable();
            $table->boolean('hide_from_delivery')->default(false);
            $table->boolean('always_load')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['unit_names', 'hide_from_delivery', 'always_load']);
        });
    }
};
