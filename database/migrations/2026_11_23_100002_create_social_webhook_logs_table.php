<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Logt elke poging om een uitgaande Sociana-webhook te versturen (status + response).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id')->nullable();
            $table->string('event');
            $table->json('payload')->nullable();
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->text('response')->nullable();
            $table->boolean('success')->default(false);
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->timestamps();

            $table->index(['account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_webhook_logs');
    }
};
