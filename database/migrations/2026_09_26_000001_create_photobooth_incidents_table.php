<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Storingenlog per fysieke photobooth (asset + unit_number). Personeel meldt vanaf de shift,
 * admin kan ook handmatig toevoegen bij het product. Zo kun je per booth patronen onderzoeken.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photobooth_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('unit_number')->nullable();
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->unsignedBigInteger('reported_by_staff_id')->nullable();
            $table->date('occurred_on');
            $table->text('note');                 // korte notitie: wat was er aan de hand
            $table->text('resolution')->nullable(); // hoe is het opgelost
            $table->boolean('resolved')->default(false);
            $table->timestamps();

            $table->index(['account_id', 'asset_id', 'unit_number']);
            $table->index(['account_id', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photobooth_incidents');
    }
};
