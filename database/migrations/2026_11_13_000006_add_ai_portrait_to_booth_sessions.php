<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** AI-portret per sessie: de gast vraagt het aan op de booth, de CRM maakt het op de achtergrond. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booth_sessions', function (Blueprint $table) {
            $table->string('ai_style', 40)->nullable();
            $table->string('ai_status', 20)->nullable();   // pending | done | failed
            $table->text('ai_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('booth_sessions', fn (Blueprint $t) => $t->dropColumn(['ai_style', 'ai_status', 'ai_error']));
    }
};
