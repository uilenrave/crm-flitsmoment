<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sessies die een booth uploadt: één rij per opname van een gast, met de bestanden voor de galerij. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booth_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('booth_token_id')->nullable();
            $table->string('session_id', 60);                 // id van de sessie op de booth
            $table->string('share_token', 40)->unique();      // staat in de QR-code van de gast
            $table->string('type', 20)->default('photo');     // photo | boomerang
            $table->string('design_key', 40)->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->json('files')->nullable();                // {strip, photos[], animation}
            $table->json('emails')->nullable();               // [{email, mailed_at}] — wordt na 30 dagen gewist
            $table->timestamps();

            $table->unique(['booking_id', 'session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booth_sessions');
    }
};
