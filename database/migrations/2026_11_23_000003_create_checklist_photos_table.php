<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto's die de bezorger maakt bij opbouw/ophalen. Dienen als bewijs (hoe achtergelaten) én
 * als input voor social media. `insta_worthy` + `caption` voeden de social-queue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('phase', 20);                 // opbouw | ophalen
            $table->string('path');
            $table->boolean('insta_worthy')->default(false);
            $table->text('caption')->nullable();
            $table->unsignedBigInteger('uploaded_by_staff_id')->nullable();
            $table->timestamp('posted_at')->nullable();  // gemarkeerd als geplaatst in social-queue
            $table->timestamps();

            $table->index(['account_id', 'insta_worthy', 'posted_at']);
            $table->index(['booking_id', 'phase']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_photos');
    }
};
