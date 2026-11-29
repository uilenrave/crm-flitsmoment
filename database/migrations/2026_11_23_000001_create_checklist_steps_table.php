<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bewerkbare checklist-stappen voor bezorgers, per fase (vertrek / opbouw / ophalen).
 * De foto's, storing- en feedback-blokken zijn vaste UI-onderdelen; dit zijn alleen de
 * simpele afvink-stappen die per account aanpasbaar zijn in het beheer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('phase', 20);                 // vertrek | opbouw | ophalen
            $table->string('label', 160);
            $table->string('icon', 16)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['account_id', 'phase', 'is_active']);
        });

        // Default-stappen voor elk bestaand account
        $defaults = [
            'vertrek' => [
                ['📦', 'Booth(s) ingeladen'],
                ['🎒', 'Props & achtergrond mee'],
                ['🖨️', 'Printer, papier & inkt'],
                ['🔌', 'Stekkerdoos / verlengsnoer'],
                ['🧰', 'Reserveonderdelen (lampje, kabel)'],
                ['📍', 'Adres & tijd gecheckt'],
            ],
            'opbouw' => [
                ['🙋', 'Gemeld bij contactpersoon'],
                ['🛠️', 'Booth opgebouwd & getest'],
                ['🖨️', 'Testprint gemaakt'],
                ['🎨', 'Props uitgestald'],
                ['☁️', 'Gallery/upload werkt'],
            ],
            'ophalen' => [
                ['🧹', 'Booth afgebouwd'],
                ['📦', 'Alles weer ingeladen'],
                ['✨', 'Locatie netjes achtergelaten'],
            ],
        ];

        $now = now();
        foreach (DB::table('accounts')->pluck('id') as $accountId) {
            foreach ($defaults as $phase => $steps) {
                foreach ($steps as $i => [$icon, $label]) {
                    DB::table('checklist_steps')->insert([
                        'account_id' => $accountId,
                        'phase'      => $phase,
                        'label'      => $label,
                        'icon'       => $icon,
                        'sort_order' => $i,
                        'is_active'  => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_steps');
    }
};
