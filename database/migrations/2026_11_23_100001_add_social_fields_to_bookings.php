<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Social-media velden op de boeking: toestemming, Instagram-handle van de klant en het moment
 * waarop de bezorger "klaar voor social" aanzette (triggert de Sociana-webhook).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('social_allowed')->default(true)->after('event_notes');
            $table->string('client_instagram')->nullable()->after('social_allowed');
            $table->timestamp('social_ready_at')->nullable()->after('client_instagram');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['social_allowed', 'client_instagram', 'social_ready_at']);
        });
    }
};
