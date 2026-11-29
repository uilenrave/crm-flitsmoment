<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Handmatig MoneyMonk-factuurnummer per boeking. MoneyMonk heeft (nog) geen API, dus dit wordt
 * met de hand gekoppeld. Staat los van de bestaande e-boekhouden-velden (die blijven werken).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('moneymonk_invoice_number', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('moneymonk_invoice_number');
        });
    }
};
