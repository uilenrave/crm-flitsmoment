<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            // Eigen AI-keys per account (credits splitsen). Leeg = terugvallen op de globale key.
            if (! Schema::hasColumn('accounts', 'gemini_api_key')) {
                $table->string('gemini_api_key')->nullable()->after('eboekhouden_api_key');
            }
            if (! Schema::hasColumn('accounts', 'openai_api_key')) {
                $table->string('openai_api_key')->nullable()->after('gemini_api_key');
            }
            // Template-pad (Canva/Photoshop) in het klantportaal aan/uit per account.
            if (! Schema::hasColumn('accounts', 'strip_canva_enabled')) {
                $table->boolean('strip_canva_enabled')->default(true)->after('openai_api_key');
            }
        });
    }

    public function down(): void
    {
        // Keys/instellingen bewust niet droppen.
    }
};
