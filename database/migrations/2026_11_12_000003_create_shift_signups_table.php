<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aanmeldingen van medewerkers op een opengezette shift. De beheerder kiest daarna wie de
 * shift krijgt (vult staff_id / staff_id_2 op de shift). Eén antwoord per medewerker per shift.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->string('response', 10)->default('yes'); // yes | no
            $table->timestamps();

            $table->unique(['shift_id', 'staff_id']);
            $table->index(['account_id', 'shift_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_signups');
    }
};
