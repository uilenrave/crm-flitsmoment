<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booth-instellingen per boeking (met standaard per account), en per sessie wat er geprint is
 * en welke gegevens de gast heeft achtergelaten. Volledig additief (alles nullable/default).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->json('booth_settings')->nullable();       // alleen wat afwijkt van de standaard
            $table->string('booth_logo_path')->nullable();     // logo op het startscherm van de booth
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->json('booth_defaults')->nullable();        // standaard-instellingen voor alle boekingen
        });

        Schema::table('booth_sessions', function (Blueprint $table) {
            $table->unsignedSmallInteger('sheets_printed')->default(0);
            $table->string('lead_name', 150)->nullable();
            $table->string('lead_email', 150)->nullable();
            $table->boolean('lead_consent')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('booth_sessions', fn (Blueprint $t) => $t->dropColumn(['sheets_printed', 'lead_name', 'lead_email', 'lead_consent']));
        Schema::table('accounts', fn (Blueprint $t) => $t->dropColumn('booth_defaults'));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['booth_settings', 'booth_logo_path']));
    }
};
