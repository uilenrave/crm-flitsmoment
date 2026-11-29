<?php

namespace Tests\Feature;

use App\Mail\BoothShareMail;
use App\Models\Account;
use App\Models\Booking;
use App\Models\BoothSession;
use App\Models\BoothToken;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Upload van sessies door de booth, de pagina van de gast en de eigen galerij van de klant. */
class BoothGalleryTest extends TestCase
{
    /** Hermetisch schema (zie BoothApiTest): de volledige migratieketen draait niet op sqlite. */
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['booth_sessions', 'booth_tokens', 'bookings', 'accounts'] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type')->default('headquarters');
            $table->text('booth_defaults')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->string('booking_number', 50);
            $table->string('customer_name', 150);
            $table->date('event_date');
            $table->string('status')->default('confirmed');
            $table->string('gallery_url')->nullable();
            $table->string('gallery_token', 32)->nullable();
            $table->text('booth_settings')->nullable();
            $table->string('booth_logo_path')->nullable();
            $table->boolean('is_multi_day')->default(false);
            $table->date('event_end_date')->nullable();
            $table->timestamps();
        });

        Schema::create('booth_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->string('name');
            $table->unsignedTinyInteger('unit_number')->nullable();
            $table->string('token', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('booth_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('booth_token_id')->nullable();
            $table->string('session_id', 60);
            $table->string('share_token', 40)->unique();
            $table->string('type', 20)->default('photo');
            $table->string('design_key', 40)->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->text('files')->nullable();
            $table->text('emails')->nullable();
            $table->unsignedSmallInteger('sheets_printed')->default(0);
            $table->string('lead_name', 150)->nullable();
            $table->string('lead_email', 150)->nullable();
            $table->boolean('lead_consent')->default(false);
            $table->string('ai_style', 40)->nullable();
            $table->string('ai_status', 20)->nullable();
            $table->text('ai_error')->nullable();
            $table->text('survey')->nullable();
            $table->unsignedInteger('share_views')->default(0);
            $table->timestamps();
            $table->unique(['booking_id', 'session_id']);
        });

        Storage::fake('local');
        Mail::fake();
    }

    private function setting(string $name = 'A'): array
    {
        $account = Account::forceCreate(['name' => $name]);
        $plain   = Str::random(64);
        BoothToken::create(['account_id' => $account->id, 'name' => 'Booth', 'token' => BoothToken::hashToken($plain)]);
        $booking = Booking::withoutEvents(fn () => Booking::create([
            'account_id' => $account->id, 'booking_number' => '26-' . $account->id, 'customer_name' => 'Sanne & Tom',
            'event_date' => now()->toDateString(), 'status' => 'confirmed',
        ]));

        return [$booking, ['Authorization' => 'Bearer ' . $plain]];
    }

    private function payload(Booking $booking, array $extra = []): array
    {
        return array_merge([
            'booking_id'  => $booking->id,
            'session_id'  => '2026-11-13T10-00-00-000Z',
            'share_token' => 'abcdefghij0123456789',
            'type'        => 'photo',
            'design_key'  => 'main',
            'strip'       => UploadedFile::fake()->image('wat dan ook.jpg', 600, 1800),
            'photos'      => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            'animation'   => UploadedFile::fake()->create('x.mp4', 50, 'video/mp4'),
        ], $extra);
    }

    public function test_upload_slaat_bestanden_op_onder_vaste_namen_en_is_herhaalbaar(): void
    {
        [$booking, $auth] = $this->setting();

        $this->post('/api/booth/sessions', $this->payload($booking), $auth + ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.files', 4);

        $session = BoothSession::first();
        $this->assertSame(['strip' => 'strip.jpg', 'photos' => ['foto-1.jpg', 'foto-2.jpg'], 'animation' => 'animatie.mp4'], $session->files);
        Storage::disk('local')->assertExists("booth-gallery/{$booking->id}/2026-11-13T10-00-00-000Z/strip.jpg");
        Storage::disk('local')->assertExists("booth-gallery/{$booking->id}/2026-11-13T10-00-00-000Z/foto-2.jpg");
        $this->assertNotNull($booking->refresh()->gallery_token, 'galerij-token wordt bij de eerste upload aangemaakt');

        // Nog een keer dezelfde sessie → bijgewerkt, niet dubbel.
        $this->post('/api/booth/sessions', $this->payload($booking), $auth + ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(1, BoothSession::count());
    }

    public function test_upload_alleen_voor_boekingen_van_het_eigen_account_en_met_token(): void
    {
        [$mine] = $this->setting('A');
        [, $otherAuth] = $this->setting('B');

        $this->post('/api/booth/sessions', $this->payload($mine), ['Accept' => 'application/json'])->assertStatus(401);
        $this->post('/api/booth/sessions', $this->payload($mine), $otherAuth + ['Accept' => 'application/json'])->assertNotFound();
        $this->assertSame(0, BoothSession::count());
    }

    public function test_deeltoken_van_een_andere_sessie_wordt_geweigerd(): void
    {
        [$booking, $auth] = $this->setting();
        $json = $auth + ['Accept' => 'application/json'];

        $this->post('/api/booth/sessions', $this->payload($booking), $json)->assertCreated();
        $this->post('/api/booth/sessions', $this->payload($booking, ['session_id' => 'andere-sessie']), $json)->assertStatus(409);
    }

    public function test_gast_krijgt_een_keer_mail_en_een_later_adres_ook(): void
    {
        [$booking, $auth] = $this->setting();
        $json = $auth + ['Accept' => 'application/json'];

        $this->post('/api/booth/sessions', $this->payload($booking, ['emails' => ['gast@example.test']]), $json)->assertCreated();
        Mail::assertSent(BoothShareMail::class, 1);

        // Zelfde adres opnieuw + een nieuw adres, zonder bestanden: alleen het nieuwe adres krijgt mail.
        $this->post('/api/booth/sessions', [
            'booking_id' => $booking->id, 'session_id' => '2026-11-13T10-00-00-000Z', 'share_token' => 'abcdefghij0123456789',
            'type' => 'photo', 'emails' => ['GAST@example.test', 'tweede@example.test'],
        ], $json)->assertOk();

        Mail::assertSent(BoothShareMail::class, 2);
        Mail::assertSent(BoothShareMail::class, fn ($m) => $m->hasTo('tweede@example.test'));
        $this->assertCount(2, BoothSession::first()->emails);
        $this->assertSame(4, count(BoothSession::first()->fileNames()), 'bestanden blijven staan bij een upload zonder bestanden');
    }

    public function test_gastpagina_toont_alleen_de_eigen_sessie_en_wacht_netjes_op_een_upload(): void
    {
        [$booking, $auth] = $this->setting();
        $this->post('/api/booth/sessions', $this->payload($booking), $auth + ['Accept' => 'application/json'])->assertCreated();

        $this->get('/s/abcdefghij0123456789')->assertOk()->assertSee('Sanne & Tom')->assertSee('foto-2.jpg');
        $this->get('/s/abcdefghij0123456789/f/strip.jpg')->assertOk();
        $this->get('/s/abcdefghij0123456789/f/meta.json')->assertNotFound();
        $this->get('/s/abcdefghij0123456789/f/..%2Fstrip.jpg')->assertNotFound();

        // Onbekend token: geen fout, maar "komen eraan".
        $this->get('/s/nogniet0123456789abcd')->assertStatus(202)->assertSee('komen eraan');
        $this->get('/s/nogniet0123456789abcd/f/strip.jpg')->assertNotFound();
    }

    public function test_eigen_galerij_van_de_klant_toont_alle_sessies(): void
    {
        [$booking, $auth] = $this->setting();
        $json = $auth + ['Accept' => 'application/json'];
        $this->post('/api/booth/sessions', $this->payload($booking), $json)->assertCreated();
        $this->post('/api/booth/sessions', [
            'booking_id' => $booking->id, 'session_id' => 'boomerang-1', 'share_token' => 'zyxwvutsrq9876543210', 'type' => 'boomerang',
            'animation' => UploadedFile::fake()->create('b.mp4', 80, 'video/mp4'),
        ], $json)->assertCreated();

        $token = $booking->refresh()->gallery_token;

        $this->get("/g/{$token}")->assertOk()->assertSee('2 opnames')->assertSee('boomerang-1')->assertSee('Alles downloaden');
        $this->get("/g/{$token}/f/boomerang-1/animatie.mp4")->assertOk();
        $this->get("/g/{$token}/f/boomerang-1/strip.jpg")->assertNotFound();
        $this->get('/g/bestaatniet')->assertNotFound();
    }

    public function test_instellingen_lagen_standaard_account_boeking_en_onzin_valt_weg(): void
    {
        [$booking] = $this->setting();
        $booking->account->forceFill(['booth_defaults' => ['maxSheetsPerSession' => 2, 'accent' => '#112233']])->save();
        $booking->forceFill(['booth_settings' => ['modes' => ['photo', 'boomerang', 'onzin'], 'countdownFirst' => 99, 'accent' => 'rood', 'hack' => 1]])->saveQuietly();

        $s = \App\Services\BoothSettings::effective($booking->fresh());

        $this->assertSame(['photo', 'boomerang'], $s['modes']);
        $this->assertSame(15, $s['countdownFirst'], 'begrensd');
        $this->assertSame(2, $s['maxSheetsPerSession'], 'van het account');
        $this->assertSame('#112233', $s['accent'], 'ongeldige kleur van de boeking valt terug op het account');
        $this->assertSame(3, $s['countdownNext'], 'vaste standaard');
        $this->assertArrayNotHasKey('hack', $s);

        // Alleen het verschil met de laag eronder wordt bewaard.
        $this->assertSame(['glam' => true], \App\Services\BoothSettings::diff(['glam' => '1', 'gif' => '1', 'countdownNext' => '3'], \App\Services\BoothSettings::DEFAULTS));
    }

    public function test_booth_krijgt_instellingen_mee_en_stuurt_prints_en_gegevens_terug(): void
    {
        [$booking, $auth] = $this->setting();
        $booking->forceFill(['booth_settings' => ['leadCapture' => 'required', 'guestsSeeGallery' => true]])->saveQuietly();
        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedTinyInteger('unit_number')->nullable();
            $table->timestamps();
        });

        $row = collect($this->getJson('/api/booth/bookings', $auth)->assertOk()->json('data'))->firstWhere('id', $booking->id);
        $this->assertSame('required', $row['booth']['leadCapture']);
        $this->assertSame('Tik om te beginnen', $row['booth']['startText']);
        $this->assertNull($row['booth']['logo']);

        $json = $auth + ['Accept' => 'application/json'];
        $this->post('/api/booth/sessions', $this->payload($booking, [
            'sheets_printed' => 2, 'lead_name' => 'Sanne', 'lead_email' => 'sanne@example.test', 'lead_consent' => '1',
        ]), $json)->assertCreated();
        // Later nog een vel geprint: alleen de teller gaat mee.
        $this->post('/api/booth/sessions', [
            'booking_id' => $booking->id, 'session_id' => '2026-11-13T10-00-00-000Z', 'share_token' => 'abcdefghij0123456789', 'type' => 'photo', 'sheets_printed' => 3,
        ], $json)->assertOk();

        $session = BoothSession::first();
        $this->assertSame(3, $session->sheets_printed);
        $this->assertSame('Sanne', $session->lead_name);
        $this->assertTrue($session->lead_consent);

        $stats = \App\Http\Controllers\BoothSettingsController::stats($booking);
        $this->assertSame(1, $stats['sessions']);
        $this->assertSame(3, $stats['sheets']);
        $this->assertSame(1, $stats['leads']);

        // Gasten mogen bij deze boeking de hele galerij zien.
        $this->get('/s/abcdefghij0123456789')->assertOk()->assertSee('Bekijk alle foto');
    }

    public function test_live_diashow_geeft_nieuwste_opnames(): void
    {
        [$booking, $auth] = $this->setting();
        $this->post('/api/booth/sessions', $this->payload($booking), $auth + ['Accept' => 'application/json'])->assertCreated();
        $token = $booking->refresh()->gallery_token;

        $this->get("/g/{$token}/live")->assertOk()->assertSee('live.json');
        $items = $this->getJson("/g/{$token}/live.json")->assertOk()->json('items');
        $this->assertCount(1, $items);
        $this->assertSame('image', $items[0]['kind']);
        $this->assertStringEndsWith('/strip.jpg', $items[0]['url']);
        $this->getJson('/g/bestaatniet/live.json')->assertNotFound();
    }

    public function test_opruimen_doet_niets_zonder_termijn_en_ruimt_daarna_alleen_oude_events_op(): void
    {
        [$old, $auth] = $this->setting('A');
        $json = $auth + ['Accept' => 'application/json'];
        $this->post('/api/booth/sessions', $this->payload($old), $json)->assertCreated();
        $old->forceFill(['event_date' => now()->subMonths(8)->toDateString()])->saveQuietly();

        $this->artisan('booth:gallery-cleanup')->assertSuccessful();
        $this->assertSame(1, BoothSession::count(), 'zonder termijn blijft alles staan');

        config(['booth.gallery_retention_months' => 6]);
        $this->artisan('booth:gallery-cleanup', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(1, BoothSession::count());

        $this->artisan('booth:gallery-cleanup')->assertSuccessful();
        $this->assertSame(0, BoothSession::count());
        Storage::disk('local')->assertMissing("booth-gallery/{$old->id}/2026-11-13T10-00-00-000Z/strip.jpg");
    }

    public function test_bestaande_externe_galerij_blijft_werken_ook_zonder_booth_tabel(): void
    {
        [$booking] = $this->setting();
        $booking->forceFill(['gallery_token' => 'bestaandtoken', 'gallery_url' => 'https://fotoshare.co/e/abc'])->saveQuietly();

        // Zoals nu voor elke Lumabooth-boeking: geen booth-sessies → de bestaande pagina met de externe link.
        $this->get('/g/bestaandtoken')->assertOk()->assertSee('fotoshare.co/e/abc', false);

        // Zelfs als de nieuwe tabel er (nog) niet is, bijvoorbeeld midden in een deploy.
        Schema::drop('booth_sessions');
        $this->get('/g/bestaandtoken')->assertOk()->assertSee('fotoshare.co/e/abc', false);

        // Zonder externe link en zonder sessies bestaat de pagina niet, net als voorheen.
        $booking->forceFill(['gallery_url' => null])->saveQuietly();
        $this->get('/g/bestaandtoken')->assertNotFound();
    }

    /** Nagemaakte beelddienst: geen echte aanroep, geen kosten. */
    private function fakeImages(bool $fail = false): void
    {
        $provider = new class($fail) implements \App\Services\ImageGeneration\Contracts\ImageGenerationProvider {
            public array $calls = [];
            public function __construct(private bool $fail) {}
            public function generate(string $prompt, array $referenceImagePaths = [], ?string $maskPath = null): \App\Services\ImageGeneration\DTO\GeneratedImage
            {
                if ($this->fail) {
                    throw new \RuntimeException('dienst niet bereikbaar');
                }
                $this->calls[] = [$prompt, file_exists($referenceImagePaths[0] ?? '')];
                return new \App\Services\ImageGeneration\DTO\GeneratedImage('AI-BEELD', 'image/png', 'nep');
            }
            public function name(): string { return 'nep'; }
        };
        $manager = \Mockery::mock(\App\Services\ImageGeneration\ImageGenerationManager::class);
        $manager->shouldReceive('driver')->andReturn($provider);
        $this->app->instance(\App\Services\ImageGeneration\ImageGenerationManager::class, $manager);
    }

    public function test_ai_portret_alleen_als_de_boeking_het_toestaat_en_verschijnt_op_de_gastpagina(): void
    {
        [$booking, $auth] = $this->setting();
        $json = $auth + ['Accept' => 'application/json'];

        // Niet aangezet voor deze boeking → de aanvraag wordt genegeerd.
        $this->post('/api/booth/sessions', $this->payload($booking, ['ai_style' => 'vintage']), $json)->assertCreated();
        $this->assertNull(BoothSession::first()->ai_status);
        $this->post('/api/booth/sessions', $this->payload($booking, ['ai_style' => 'bestaat-niet']), $json)->assertStatus(422);

        $booking->forceFill(['booth_settings' => ['aiPortrait' => true]])->saveQuietly();
        $this->post('/api/booth/sessions', $this->payload($booking, ['ai_style' => 'vintage']), $json)->assertOk();
        $this->assertSame('pending', BoothSession::first()->ai_status);
        $this->get('/s/abcdefghij0123456789')->assertOk()->assertSee('wordt gemaakt');

        $this->fakeImages();
        $this->artisan('booth:ai-portraits')->assertSuccessful();

        $session = BoothSession::first();
        $this->assertSame('done', $session->ai_status);
        $this->assertSame('ai-portret.png', $session->aiPortrait());
        Storage::disk('local')->assertExists($session->directory() . '/ai-portret.png');
        $this->get('/s/abcdefghij0123456789')->assertOk()->assertSee('Download AI-portret');
        $this->get('/s/abcdefghij0123456789/f/ai-portret.png')->assertOk();

        // Nog een keer draaien doet niets meer.
        $this->artisan('booth:ai-portraits')->assertSuccessful();
    }

    public function test_mislukt_ai_portret_laat_de_rest_van_de_sessie_ongemoeid(): void
    {
        [$booking, $auth] = $this->setting();
        $booking->forceFill(['booth_settings' => ['aiPortrait' => true]])->saveQuietly();
        $this->post('/api/booth/sessions', $this->payload($booking, ['ai_style' => 'aquarel']), $auth + ['Accept' => 'application/json'])->assertCreated();

        $this->fakeImages(fail: true);
        $this->artisan('booth:ai-portraits')->assertSuccessful();

        $session = BoothSession::first();
        $this->assertSame('failed', $session->ai_status);
        $this->assertStringContainsString('niet bereikbaar', $session->ai_error);
        $this->assertCount(4, $session->fileNames(), 'strip, foto en filmpje staan er nog');
        $this->get('/s/abcdefghij0123456789')->assertOk()->assertDontSee('AI-portret');
    }

    public function test_booth_bewaart_instellingen_en_het_crm_formulier_laat_ze_staan(): void
    {
        [$booking, $auth] = $this->setting();
        $json = $auth + ['Accept' => 'application/json'];

        $res = $this->putJson("/api/booth/bookings/{$booking->id}/settings", ['settings' => [
            'language' => 'en', 'modes' => ['photo', 'video', 'gif', 'onzin'], 'previewSeconds' => 99, 'countdownNext' => 3,
            'aiEnabled' => true, 'aiPrompt' => 'Maak er een aquarel van', 'aiProvider' => 'openai',
            'surveyEnabled' => true,
            'survey' => [
                ['id' => 'v1', 'type' => 'choice', 'label' => 'Hoe was het feest?', 'options' => ['Top', 'Goed', ''], 'required' => true],
                ['id' => 'v2', 'type' => 'choice', 'label' => 'Zonder keuzes', 'options' => ['Eén']],
                ['id' => 'v3', 'type' => 'hack', 'label' => 'x'],
                ['id' => 'v4', 'type' => 'email', 'label' => 'Je mailadres'],
            ],
            'layouts' => ['main' => [['x' => 0.1, 'y' => 0.1, 'w' => 5, 'h' => 0.2], ['x' => 'a']], '../x' => [['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1]]],
            'mailSubject' => 'Jullie foto', 'mailHtml' => '<p>Hoi! <a href="{{link}}">Klik</a></p>',
        ]], $json)->assertOk();

        $booth = $res->json('data.booth');
        $this->assertSame('en', $booth['language']);
        $this->assertSame(['photo', 'video', 'gif'], $booth['modes']);
        $this->assertSame(10, $booth['previewSeconds'], 'begrensd');
        $this->assertCount(2, $booth['survey'], 'alleen geldige vragen blijven over');
        $this->assertSame(['Top', 'Goed'], $booth['survey'][0]['options']);
        $this->assertSame([['x' => 0.1, 'y' => 0.1, 'w' => 0.9, 'h' => 0.2]], $booth['layouts']['main']);
        $this->assertArrayNotHasKey('../x', $booth['layouts']);

        $stored = $booking->fresh()->booth_settings;
        $this->assertArrayNotHasKey('countdownNext', $stored, 'wat gelijk is aan de standaard wordt niet bewaard');

        // Een andere booth (ander account) mag hier niet aankomen.
        [, $other] = $this->setting('B');
        $this->putJson("/api/booth/bookings/{$booking->id}/settings", ['settings' => ['language' => 'nl']], $other + ['Accept' => 'application/json'])->assertNotFound();

        // Opslaan van het CRM-formulier (dat de enquête niet kent) laat de enquête en de AI-prompt staan.
        $user = new \App\Models\User();
        $user->forceFill(['id' => 1, 'account_id' => $booking->account_id, 'role' => 'admin']);
        $this->actingAs($user)->post("/bookings/{$booking->id}/booth-instellingen", ['modes' => ['photo'], 'countdownFirst' => 7, 'gif' => '1'])->assertRedirect();
        $after = \App\Services\BoothSettings::effective($booking->fresh());
        $this->assertSame(7, $after['countdownFirst']);
        $this->assertSame(['photo'], $after['modes']);
        $this->assertCount(2, $after['survey']);
        $this->assertSame('Maak er een aquarel van', $after['aiPrompt']);
    }

    public function test_ai_foto_gebruikt_prompt_en_dienst_van_de_boeking_en_faalt_netjes(): void
    {
        [$booking, $auth] = $this->setting();
        $json = $auth + ['Accept' => 'application/json'];
        $photo = fn () => ['booking_id' => $booking->id, 'photo' => UploadedFile::fake()->image('f.jpg')];

        // Niet aangezet → geweigerd, zonder de beelddienst aan te roepen.
        $this->post('/api/booth/ai', $photo(), $json)->assertForbidden();

        $booking->forceFill(['booth_settings' => ['aiEnabled' => true, 'aiPrompt' => 'Maak er pop-art van', 'aiProvider' => 'openai']])->saveQuietly();

        $provider = new class implements \App\Services\ImageGeneration\Contracts\ImageGenerationProvider {
            public array $calls = [];
            public bool $fail = false;
            public function generate(string $prompt, array $referenceImagePaths = [], ?string $maskPath = null): \App\Services\ImageGeneration\DTO\GeneratedImage
            {
                if ($this->fail) { throw new \RuntimeException('dienst plat'); }
                $this->calls[] = [$prompt, str_ends_with($referenceImagePaths[0], '.jpg') && file_exists($referenceImagePaths[0])];
                return new \App\Services\ImageGeneration\DTO\GeneratedImage('AI-BEELD', 'image/png', 'nep');
            }
            public function name(): string { return 'nep'; }
        };
        $manager = \Mockery::mock(\App\Services\ImageGeneration\ImageGenerationManager::class);
        $manager->shouldReceive('driver')->with('openai')->andReturn($provider);
        $this->app->instance(\App\Services\ImageGeneration\ImageGenerationManager::class, $manager);

        $res = $this->post('/api/booth/ai', $photo(), $json)->assertOk();
        $this->assertSame('AI-BEELD', $res->getContent());
        $this->assertSame('image/png', $res->headers->get('Content-Type'));
        $this->assertSame([['Maak er pop-art van', true]], $provider->calls);

        $provider->fail = true;
        $this->post('/api/booth/ai', $photo(), $json)->assertStatus(502);
    }

    public function test_enquete_antwoorden_video_en_qr_teller_komen_in_de_cijfers(): void
    {
        [$booking, $auth] = $this->setting();
        $json = $auth + ['Accept' => 'application/json'];

        $this->post('/api/booth/sessions', $this->payload($booking, [
            'survey' => json_encode([['id' => 'v1', 'label' => 'Hoe was het feest?', 'answer' => 'Top'], ['id' => 'v2', 'label' => 'Tip?', 'answer' => ['a', 'b']]]),
        ]), $json)->assertCreated();
        $this->post('/api/booth/sessions', [
            'booking_id' => $booking->id, 'session_id' => 'video-1', 'share_token' => 'videovideo1234567890', 'type' => 'video',
            'animation' => UploadedFile::fake()->create('v.mp4', 200, 'video/mp4'),
        ], $json)->assertCreated();

        $this->assertSame('a, b', BoothSession::first()->survey[1]['answer']);

        $this->get('/s/abcdefghij0123456789')->assertOk();
        $this->get('/s/abcdefghij0123456789')->assertOk();

        $stats = $this->getJson("/api/booth/bookings/{$booking->id}/stats", $auth)->assertOk()->json('data');
        $this->assertSame(2, $stats['sessions']);
        $this->assertSame(1, $stats['videos']);
        $this->assertSame(2, $stats['qr_views']);
        $this->assertSame(1, $stats['surveys']);
    }

    public function test_deelmail_gebruikt_het_eigen_template_van_het_event(): void
    {
        [$booking, $auth] = $this->setting();
        $booking->forceFill(['booth_settings' => ['mailSubject' => 'Bedankt voor het komen', 'mailHtml' => '<h1>{{naam}}</h1><a href="{{link}}">Foto</a>']])->saveQuietly();
        $this->post('/api/booth/sessions', $this->payload($booking, ['emails' => ['gast@example.test']]), $auth + ['Accept' => 'application/json'])->assertCreated();

        Mail::assertSent(BoothShareMail::class, function (BoothShareMail $mail) {
            $html = $mail->render();
            return $mail->envelope()->subject === 'Bedankt voor het komen'
                && str_contains($html, '<h1>Sanne &amp; Tom</h1>')
                && str_contains($html, '/s/abcdefghij0123456789');
        });
    }
}
