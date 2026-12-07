<?php

use App\Models\Booking;
use App\Scopes\AccountScope;
use App\Services\MailService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Dagelijkse mailautomatisering om 08:00
 *
 * Lokaal testen: php artisan schedule:work
 * Productie cron: * * * * * cd /pad/naar/project && php artisan schedule:run >> /dev/null 2>&1
 */
Schedule::call(function () {
    $mail = app(MailService::class);

    // ── 1. 7 dagen na event: upsell gedrukte foto's → klant ──
    Booking::withoutGlobalScope(AccountScope::class)
        ->with('account')
        ->whereDate('event_date', now()->subDays(7))
        ->whereNotIn('status', ['cancelled', 'no_show'])
        ->each(function (Booking $booking) use ($mail) {
            if ($booking->customer_email) {
                $mail->send('customer_photo_upsell', $booking, $booking->customer_email);
            }
        });

    // ── 2. 7 dagen voor event: fotostrip nog niet "Klaar voor productie" → admin ──
    // Basis is de fotostrip-status: alleen mailen als die 7 dagen vooraf nog niet op 'ready' staat
    // (incl. boekingen zonder status). Staat hij al op 'ready', dan is een herinnering onnodig.
    Booking::withoutGlobalScope(AccountScope::class)
        ->with('account')
        ->whereDate('event_date', now()->addDays(7))
        ->where(function ($q) {
            $q->whereNull('strip_status')->orWhere('strip_status', '!=', 'ready');
        })
        ->whereNotIn('status', ['cancelled', 'no_show'])
        ->each(function (Booking $booking) use ($mail) {
            if ($booking->account->email) {
                $mail->send('admin_strip_reminder', $booking, $booking->account->email);
            }
        });

    // ── 3. Dag na event: foto's digitaal doorsturen reminder → admin ──
    Booking::withoutGlobalScope(AccountScope::class)
        ->with('account')
        ->whereDate('event_date', now()->subDay())
        ->whereNotIn('status', ['cancelled', 'no_show'])
        ->each(function (Booking $booking) use ($mail) {
            if ($booking->account->email) {
                $mail->send('admin_event_finished', $booking, $booking->account->email);
            }
        });

    // ── (Automatische klant-herinnering "Fotostrip keuze herinnering" is bewust verwijderd —
    //     deze mail wordt niet meer automatisch verstuurd. De template blijft bestaan voor de
    //     handmatige knop op de boeking.) ──

    // ── 5. ~48u voor ophalen (To Go): herinnering met ophaal- + retourtijd → klant ──
    Booking::withoutGlobalScope(AccountScope::class)
        ->with('account')
        ->where('booking_type', 'to_go')
        ->whereNotIn('status', ['cancelled', 'no_show'])
        ->whereNotNull('customer_email')
        ->whereNotNull('customer_pickup_at')
        ->whereDate('customer_pickup_at', now()->addDays(2)->toDateString())
        ->each(function (Booking $booking) use ($mail) {
            $mail->send('customer_to_go_reminder', $booking, $booking->customer_email);
        });

    // ── 6. ~48u voor bezorging (Full Service): herinnering met bezorg- + ophaaltijd → klant ──
    Booking::withoutGlobalScope(AccountScope::class)
        ->with('account')
        ->where('booking_type', 'full_service')
        ->whereNotIn('status', ['cancelled', 'no_show'])
        ->whereNotNull('customer_email')
        ->whereNotNull('delivery_at')
        ->whereDate('delivery_at', now()->addDays(2)->toDateString())
        ->each(function (Booking $booking) use ($mail) {
            $mail->send('customer_full_service_reminder', $booking, $booking->customer_email);
        });

})->daily()->at('08:00')->name('dagelijkse-mail-automatisering')->withoutOverlapping();

/**
 * Elk uur: review-mail 24u na event starttijd
 *
 * Stuurt één keer een review verzoek naar klanten waarvan het event
 * 24 uur geleden is gestart (op basis van event_date + event_start_time).
 */
Schedule::call(function () {
    $mail = app(MailService::class);

    Booking::withoutGlobalScope(AccountScope::class)
        ->with('account')
        ->whereNull('review_mail_sent_at')
        ->whereNotNull('customer_email')
        ->whereIn('status', ['confirmed', 'completed'])
        ->whereRaw("TIMESTAMP(event_date, IFNULL(event_start_time, '00:00:00')) <= DATE_SUB(NOW(), INTERVAL 24 HOUR)")
        ->whereRaw("TIMESTAMP(event_date, IFNULL(event_start_time, '00:00:00')) >= DATE_SUB(NOW(), INTERVAL 7 DAY)")
        ->each(function (Booking $booking) use ($mail) {
            $sent = $mail->send('customer_review_request', $booking, $booking->customer_email);
            if ($sent) {
                $booking->update(['review_mail_sent_at' => now()]);
            }
        });

})->hourly()->name('review-mail-automatisering')->withoutOverlapping();

/**
 * Elk uur: CRM-signalen omzetten in taken voor todo.flitsmoment.nl
 *
 * Maakt taken aan voor offertes zonder reactie, klussen zonder galerij en
 * shifts met open plekken — en vinkt ze weer af zodra het CRM ze oplost.
 */
Schedule::command('taken:sync')
    ->hourly()
    ->name('crm-signalen-naar-taken')
    ->withoutOverlapping();

/**
 * Middernacht: het dagplan van de afgelopen dag sluiten.
 *
 * Afgevinkte taken verdwijnen uit de balk bovenin (en staan bij Klaar),
 * onafgemaakte taken gaan terug naar hun eigen lijst.
 */
Schedule::command('dagplan:afsluiten')
    ->dailyAt('00:00')
    ->name('dagplan-afsluiten')
    ->withoutOverlapping();

/**
 * Dagelijks 07:30 (NL-tijd): samenvatting van alle booths per account → account-mailadres.
 * Handmatig testen: php artisan booth:daily-digest
 *
 * UITGEZET 2026-12-07 — booth-software-ontwikkeling uitgesteld naar januari.
 * Weer aanzetten: onderstaand blok uit-commentariëren.
 */
// Schedule::command('booth:daily-digest')
//     ->dailyAt('07:30')
//     ->timezone('Europe/Amsterdam')
//     ->name('booth-dagoverzicht')
//     ->withoutOverlapping();

/**
 * Dagelijks: mailadressen die gasten op de booth invulden wissen na de bewaartermijn
 * (config booth.email_retention_days). De foto's zelf blijven staan.
 */
Schedule::call(function () {
    \App\Models\BoothSession::whereNotNull('emails')
        ->where('created_at', '<', now()->subDays((int) config('booth.email_retention_days', 30)))
        ->update(['emails' => null]);
})->dailyAt('03:15')->name('booth-mailadressen-wissen')->withoutOverlapping();

/** Dagelijks: galerijen opruimen na de bewaartermijn. Doet niets zolang er geen termijn is ingesteld. */
Schedule::command('booth:gallery-cleanup')->dailyAt('03:30')->name('booth-galerij-opruimen')->withoutOverlapping();

/** Elke minuut: aangevraagde AI-portretten maken. Doet niets als er geen aanvragen zijn. */
Schedule::command('booth:ai-portraits')->everyMinute()->name('booth-ai-portretten')->withoutOverlapping();

/** Elke minuut: de queue leegwerken (o.a. uitgaande Sociana-webhooks). Shared hosting heeft
    geen permanente worker; dit verwerkt wachtende jobs met retries en stopt als de queue leeg is. */
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()->name('queue-drain')->withoutOverlapping();
