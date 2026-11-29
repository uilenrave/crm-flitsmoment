<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contactpersoon op locatie: naam toevoegen.
 *
 * We vervangen het e-mailveld door een naam. Conform de migratie-regels droppen we
 * location_contact_email NIET direct — die blijft (nullable) staan voor bestaande data
 * en wordt in de code niet meer uitgevraagd/getoond. Over een paar weken pas droppen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('location_contact_name', 150)->nullable()->after('location_contact_type');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('location_contact_name');
        });
    }
};
