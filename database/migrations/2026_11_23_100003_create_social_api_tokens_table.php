<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bearer-tokens voor de read-only Sociana-API. Zelfde patroon als booth-tokens: alleen de
 * sha256-hash wordt opgeslagen, het platte token wordt één keer getoond.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('token', 64)->unique();      // sha256-hash
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_api_tokens');
    }
};
