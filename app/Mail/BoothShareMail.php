<?php

namespace App\Mail;

use App\Models\BoothSession;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Mail aan een gast die op de booth zijn adres heeft ingetikt: de link naar zijn eigen foto's. */
class BoothShareMail extends Mailable
{
    public function __construct(public BoothSession $session) {}

    /** Eigen onderwerp en HTML van het event, als die op de booth of in de CRM zijn ingesteld. */
    private function custom(): array
    {
        $booking = $this->session->booking;
        $s = $booking ? \App\Services\BoothSettings::effective($booking) : [];

        return [trim((string) ($s['mailSubject'] ?? '')), trim((string) ($s['mailHtml'] ?? ''))];
    }

    public function envelope(): Envelope
    {
        [$subject] = $this->custom();

        return new Envelope(subject: $subject !== '' ? $subject : "Jullie foto's van de photobooth");
    }

    public function content(): Content
    {
        $url = route('booth-share.show', $this->session->share_token);
        [, $html] = $this->custom();

        // Eigen template: {{link}} wordt de link naar de foto's, {{naam}} de naam van het event.
        if ($html !== '') {
            $body = strtr($html, [
                '{{link}}' => e($url),
                '{{naam}}' => e($this->session->booking?->customer_name ?? ''),
            ]);
            // Zonder link is de mail zinloos: dan zetten we hem eronder.
            if (! str_contains($html, '{{link}}')) {
                $body .= '<p><a href="' . e($url) . '">Bekijk jullie foto\'s</a></p>';
            }

            return new Content(htmlString: $body);
        }

        return new Content(view: 'emails.booth-share', with: ['session' => $this->session, 'url' => $url]);
    }
}
