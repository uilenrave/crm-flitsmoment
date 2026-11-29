<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voortgang van de bezorger-checklist per boeking per fase. De afgevinkte stappen staan als
 * JSON-array van checklist_step-id's; feedback/notitie is vrije tekst.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('phase', 20);                 // vertrek | opbouw | ophalen
            $table->json('checked_steps')->nullable();   // [stepId, ...]
            $table->text('note')->nullable();            // feedback van de avond e.d.
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('completed_by_staff_id')->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'phase']);
            $table->index(['account_id', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_checklists');
    }
};
