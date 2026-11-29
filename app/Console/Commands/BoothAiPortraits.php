<?php

namespace App\Console\Commands;

use App\Models\BoothSession;
use App\Services\ImageGeneration\ImageGenerationManager;
use Illuminate\Console\Command;

class BoothAiPortraits extends Command
{
    protected $signature = 'booth:ai-portraits {--limit=3 : Maximum aantal portretten per keer}';

    protected $description = 'Maakt de AI-portretten die gasten op de booth hebben aangevraagd.';

    /**
     * Draait los van de booth: mislukt of duurt dit lang, dan merkt de gast op het event daar niets
     * van. Het portret verschijnt op zijn eigen fotopagina zodra het klaar is.
     */
    public function handle(ImageGenerationManager $images): int
    {
        $sessions = BoothSession::where('ai_status', 'pending')->oldest()->limit((int) $this->option('limit'))->get();

        foreach ($sessions as $session) {
            $style = config("booth.ai_styles.{$session->ai_style}");
            $photo = $session->photos()[0] ?? null;

            if (! $style || ! $photo) {
                $session->update(['ai_status' => 'failed', 'ai_error' => 'Geen foto of onbekende stijl.']);
                continue;
            }

            // De beelddienst wil een bestand op schijf; bij opslag elders (R2) eerst een tijdelijke kopie.
            $tmp = tempnam(sys_get_temp_dir(), 'ai') . '.jpg';
            try {
                file_put_contents($tmp, BoothSession::disk()->get($session->directory() . '/' . $photo));
                $image = $images->driver()->generate($style['prompt'], [$tmp]);

                $name = 'ai-portret.' . $image->extension();
                BoothSession::disk()->put($session->directory() . '/' . $name, $image->binary);
                $session->update(['files' => array_merge($session->files ?? [], ['ai' => $name]), 'ai_status' => 'done', 'ai_error' => null]);
                $this->line("Klaar: sessie {$session->id}");
            } catch (\Throwable $e) {
                $session->update(['ai_status' => 'failed', 'ai_error' => mb_substr($e->getMessage(), 0, 500)]);
                $this->error("Mislukt: sessie {$session->id} — {$e->getMessage()}");
            } finally {
                @unlink($tmp);
            }
        }

        return self::SUCCESS;
    }
}
