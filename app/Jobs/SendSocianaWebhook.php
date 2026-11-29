<?php

namespace App\Jobs;

use App\Models\SocialWebhookLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

/**
 * Stuurt een uitgaande webhook naar Sociana (Grok Bot). 3 pogingen met oplopende backoff.
 * Elke poging wordt gelogd in social_webhook_logs.
 */
class SendSocianaWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public array $payload,
        public ?int $accountId = null,
    ) {}

    /** Oplopende wachttijd tussen pogingen (seconden). */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $url = config('services.sociana.webhook_url');

        if (! $url) {
            $this->log(null, 'Niet verstuurd: SOCIANA_WEBHOOK_URL ontbreekt.', false);
            return;   // niets geconfigureerd — niet blijven proberen
        }

        $header = config('services.sociana.webhook_header') ?: 'Authorization';
        $key    = (string) config('services.sociana.webhook_key');
        $value  = strcasecmp($header, 'Authorization') === 0 ? 'Bearer ' . $key : $key;

        try {
            $resp = Http::withHeaders([$header => $value])
                ->timeout(15)
                ->acceptJson()
                ->asJson()
                ->post($url, $this->payload);

            $this->log($resp->status(), mb_substr($resp->body(), 0, 2000), $resp->successful());

            if ($resp->failed()) {
                throw new \RuntimeException('Sociana webhook gaf status ' . $resp->status());
            }
        } catch (\Throwable $e) {
            if (! isset($resp)) {
                $this->log(null, mb_substr($e->getMessage(), 0, 2000), false);
            }
            throw $e;   // laat de queue opnieuw proberen
        }
    }

    private function log(?int $status, ?string $response, bool $success): void
    {
        SocialWebhookLog::create([
            'account_id'  => $this->accountId,
            'event'       => $this->payload['event'] ?? 'onbekend',
            'payload'     => $this->payload,
            'url'         => config('services.sociana.webhook_url'),
            'status_code' => $status,
            'response'    => $response,
            'success'     => $success,
            'attempt'     => $this->attempts() ?: 1,
        ]);
    }
}
