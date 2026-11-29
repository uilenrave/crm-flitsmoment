<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Social-media concepten die Sociana aanlevert, met een eenmalige akkoord-link voor Jesse.
 * status: concept | goedgekeurd | gepubliceerd | afgewezen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->text('caption')->nullable();
            $table->json('media')->nullable();                 // [{path, ...}]
            $table->string('status', 20)->default('concept');
            $table->string('approval_token', 64)->nullable()->unique();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->text('reject_comment')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'status']);
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_posts');
    }
};
