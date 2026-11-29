<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Korting per boekingsregel (incl. btw, zelfde basis als price_snapshot):
 *  - discount: euro-bedrag dat van de regel af gaat.
 *  - is_free:  regel is gratis weggegeven (discount = volledige regelprijs) → toon "Gratis".
 * total_price van de boeking is het netto bedrag (regels − korting).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->decimal('discount', 10, 2)->default(0);
            $table->boolean('is_free')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('booking_items', function (Blueprint $table) {
            $table->dropColumn(['discount', 'is_free']);
        });
    }
};
