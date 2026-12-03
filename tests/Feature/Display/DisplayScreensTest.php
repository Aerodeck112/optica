<?php

namespace Tests\Feature\Display;

use App\Filament\Resources\DisplayScreens\DisplayScreenResource;
use App\Filament\Resources\DisplayScreens\Pages\ListDisplayScreens;
use App\Filament\Resources\GameSessions\Pages\ViewGameSession;
use App\Filament\Resources\GameSessions\RelationManagers\ParticipantsRelationManager;
use App\Models\User;
use App\Modules\Arena\Models\GameSession;
use App\Modules\Arena\Models\Player;
use App\Modules\Arena\Services\GameSessionService;
use App\Modules\Arena\Services\PlayerService;
use App\Modules\Booking\Models\Resource;
use App\Modules\Display\Models\DisplayScreen;
use App\Modules\Display\Services\CameraRelay;
use App\Modules\Display\Services\DisplayStateBuilder;
use App\Modules\Display\Services\PairingService;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class DisplayScreensTest extends TestCase
{
    use RefreshDatabase;

    private DisplayScreen $live;

    private DisplayScreen $legends;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BaseDataSeeder::class);
        $arena = Resource::query()->create(['name' => 'Arena', 'type' => 'arena', 'capacity' => 8, 'is_active' => true]);
        $this->live = DisplayScreen::query()->where('slug', 'arena-live')->firstOrFail();
        $this->legends = DisplayScreen::query()->where('slug', 'hall-of-legends')->firstOrFail();
        $this->live->forceFill(['resource_id' => $arena->id])->save();
    }

    private function pair(DisplayScreen $screen): string
    {
        $code = app(PairingService::class)->issueCode($screen);

        return $this->postJson("/api/display/{$screen->slug}/activate", ['code' => strtolower($code), 'resolution' => '1920x1080'])->assertOk()->json('token');
    }

    private function state(DisplayScreen $screen, string $token, array $headers = [])
    {
        return $this->getJson("/api/display/{$screen->slug}/state", $headers + ['Authorization' => "Bearer {$token}"]);
    }

    private function liveSession(): GameSession
    {
        $players = app(PlayerService::class);
        $sessions = app(GameSessionService::class);
        $session = $sessions->create(['resource_id' => $this->live->resource_id, 'planned_minutes' => 45]);
        $sessions->addParticipant($session, $players->create(['nickname' => 'NovaRider', 'private_name' => 'Ion Secret', 'display_consent' => 'granted']));
        $sessions->addParticipant($session, $players->create(['nickname' => 'Ascuns', 'private_name' => 'Maria Secret', 'display_consent' => 'refused']));

        return $sessions->start($session);
    }

    public function test_the_display_page_is_a_dataless_noindex_shell(): void
    {
        $this->get('/display/arena-live')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('display-config', false)->assertDontSee('NovaRider')->assertDontSee('cookie', false);
        $this->get('/display/necunoscut')->assertNotFound();
    }

    public function test_activation_codes_are_single_use_and_the_state_needs_the_device_credential(): void
    {
        $this->getJson('/api/display/arena-live/state')->assertUnauthorized();
        $code = app(PairingService::class)->issueCode($this->live);
        $token = $this->postJson('/api/display/arena-live/activate', ['code' => $code])->assertOk()->json('token');
        $this->postJson('/api/display/arena-live/activate', ['code' => $code])->assertStatus(422);
        $this->postJson('/api/display/hall-of-legends/activate', ['code' => $code])->assertStatus(422);

        $this->state($this->live, $token)->assertOk()->assertJsonPath('screen.type', 'live_arena');
        $this->state($this->legends, $token)->assertUnauthorized(); // credențiala e legată de un singur ecran
        $this->assertNotNull($this->live->refresh()->last_seen_at);
        $this->assertNotSame($token, $this->live->device_token_hash);
    }

    public function test_revoking_a_device_cuts_its_access(): void
    {
        $token = $this->pair($this->live);
        app(PairingService::class)->revoke($this->live->refresh());

        $this->state($this->live, $token)->assertUnauthorized();
    }

    public function test_the_live_state_shows_only_the_approved_public_identity(): void
    {
        $token = $this->pair($this->live);
        $this->liveSession();

        $response = $this->state($this->live, $token)->assertOk();
        $players = $response->json('live.session.players');
        $this->assertSame(['NovaRider', 'Explorator 02'], array_column($players, 'name'));
        $this->assertSame('/media/avatars/neutral.svg', $players[1]['avatar']);
        $this->assertSame('live', $response->json('live.session.status'));
        $raw = $response->getContent();
        foreach (['Secret', 'private_name', 'email', 'phone', 'Ascuns'] as $private) {
            $this->assertStringNotContainsString($private, $raw);
        }
    }

    public function test_unchanged_state_returns_304_and_withdrawn_consent_appears_at_the_next_update(): void
    {
        $token = $this->pair($this->live);
        $session = $this->liveSession();
        $first = $this->state($this->live, $token)->assertOk();
        $this->state($this->live, $token, ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304)->assertHeader('X-Server-Time');

        $player = Player::query()->where('nickname', 'NovaRider')->firstOrFail();
        app(PlayerService::class)->setDisplayConsent($player, 'withdrawn', 'crm');

        $names = array_column($this->state($this->live, $token)->assertOk()->json('live.session.players'), 'name');
        $this->assertSame(['Explorator 01', 'Explorator 02'], $names);
    }

    public function test_finishing_shows_mission_complete_and_feeds_the_hall_of_legends_once(): void
    {
        $liveToken = $this->pair($this->live);
        $legendsToken = $this->pair($this->legends);
        $session = $this->liveSession();
        app(GameSessionService::class)->finish($session);

        $this->state($this->live, $liveToken)->assertOk()->assertJsonPath('live.session', null)->assertJsonPath('live.ended.id', $session->id);
        $rows = $this->state($this->legends, $legendsToken)->assertOk()->json('legends.rows');
        $this->assertSame([['NovaRider', 1, 1]], array_map(fn ($r) => [$r['name'], $r['rank'], $r['sessions']], $rows));
    }

    public function test_quick_commands_expire_and_the_heartbeat_reports_the_player(): void
    {
        $token = $this->pair($this->live);
        $this->live->refresh()->forceFill(['override' => ['command' => 'pause_ads', 'expires_at' => now()->addMinutes(5)->toIso8601ZuluString()]])->save();
        $this->state($this->live, $token)->assertJsonPath('override.command', 'pause_ads');

        $this->travel(6)->minutes();
        $this->postJson('/api/display/arena-live/heartbeat', ['version' => '1.0.0', 'resolution' => '1920x1080', 'uptime' => 3600, 'heap_mb' => 48], ['Authorization' => "Bearer {$token}"])->assertOk();
        $this->state($this->live, $token)->assertJsonPath('override', null);
        $this->assertSame(48, $this->live->refresh()->telemetry['heap_mb']);
        $this->assertTrue($this->live->isOnline());
    }

    public function test_reception_controls_screens_while_only_managers_pair_devices(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
        $reception = User::factory()->create(['is_active' => true]);
        $reception->assignRole('reception');
        $this->actingAs($reception);

        $this->get('/admin/display-screens')->assertOk()->assertSee('Live Arena');
        $this->get('/admin/display-playlists')->assertForbidden();
        Livewire::test(ListDisplayScreens::class)
            ->assertActionHidden(TestAction::make('pair')->table($this->live))
            ->callAction(TestAction::make('quick')->table($this->live), ['command' => 'live', 'minutes' => 15]);
        $this->assertSame('live', $this->live->refresh()->override['command']);
        $this->get(route('admin.display.preview', $this->live))->assertOk();
    }

    public function test_crm_pages_for_players_sessions_and_display_open_for_a_manager(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');
        $manager->saveAppAuthenticationSecret((new Google2FA)->generateSecretKey());
        $session = $this->liveSession();
        $this->actingAs($manager);

        $this->get('/admin/players')->assertOk()->assertSee('NovaRider');
        $this->get('/admin/game-sessions')->assertOk();
        $this->get('/admin/game-sessions/'.$session->id)->assertOk()->assertSee('Finalizează');
        Filament::setCurrentPanel('admin');
        Livewire::test(ParticipantsRelationManager::class, ['ownerRecord' => $session, 'pageClass' => ViewGameSession::class])
            ->assertOk()->assertSee('NovaRider')->assertSee('Explorator 02');
        $this->get('/admin/display-playlists/'.$this->live->display_playlist_id.'/edit')->assertOk()->assertSee('Previzualizarea rotației');
        $this->get('/admin/display-assets')->assertOk();
        $this->get('/admin/display-screens/'.$this->live->id.'/edit')->assertOk();
    }

    public function test_the_lounge_screen_shows_local_cameras_between_ads_without_sending_video_through_the_server(): void
    {
        $lounge = DisplayScreen::query()->where('slug', 'lounge')->firstOrFail();
        $lounge->forceFill(['settings' => ['cameras_source' => 'local']])->save();
        $state = app(DisplayStateBuilder::class)->build($lounge->fresh());

        $this->assertSame('http://127.0.0.1:1984', $state['cameras']['url']);
        $this->assertSame(['cam1', 'cam2', 'cam3', 'cam4'], array_column($state['cameras']['streams'], 'stream'));
        $this->assertSame('cameras', collect($state['playlist']['items'])->firstWhere('main', true)['type']);
        $this->assertTrue(collect($state['playlist']['items'])->contains('type', 'promo'), 'reclamele rulează între camere');
        $this->assertArrayHasKey('live', $state);

        // doar go2rtc de pe același PC; o adresă publică este ignorată
        $lounge->forceFill(['settings' => ['cameras_source' => 'local', 'cameras_url' => 'https://camere.example.com', 'cameras' => "sala = Sala\nbad name! = X"]])->save();
        $state = app(DisplayStateBuilder::class)->build($lounge->fresh());
        $this->assertNull($state['cameras']['url']);
        $this->assertSame([['stream' => 'sala', 'label' => 'Sala']], $state['cameras']['streams']);

        $csp = $this->get('/display/lounge')->assertOk()->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('frame-src \'self\' http://127.0.0.1:* http://localhost:*', $csp);
        $this->assertStringNotContainsString('upgrade-insecure-requests', $csp);
        $this->assertStringContainsString('upgrade-insecure-requests', $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_the_tv_shows_the_lounge_cameras_from_the_site_only_while_it_is_watching_and_only_with_the_keys(): void
    {
        Storage::fake('local');
        $lounge = DisplayScreen::query()->where('slug', 'lounge')->firstOrFail();
        $state = app(DisplayStateBuilder::class)->build($lounge);
        $this->assertSame(['source' => 'site', 'url' => '/api/display/lounge/cameras'], array_intersect_key($state['cameras'], array_flip(['source', 'url'])));

        $agentKey = app(CameraRelay::class)->issueAgentToken($lounge);
        $agent = ['Authorization' => "Bearer {$agentKey}"];
        $this->getJson('/api/display/lounge/camera-agent/status', ['Authorization' => 'Bearer awc_gresit'])->assertUnauthorized();
        $this->getJson('/api/display/lounge/camera-agent/status', $agent)->assertOk()->assertJson(['active' => false, 'cameras' => ['cam1', 'cam2', 'cam3', 'cam4']]);

        // televizorul cere o poză: din acel moment programul de la recepție știe că trebuie să trimită
        $tv = ['Authorization' => 'Bearer '.$this->pair($lounge)];
        $this->get('/api/display/lounge/cameras/cam1')->assertUnauthorized();
        $this->get('/api/display/lounge/cameras/cam1', $tv)->assertNoContent();
        $this->getJson('/api/display/lounge/camera-agent/status', $agent)->assertJson(['active' => true]);

        $jpeg = "\xFF\xD8\xFF\xE0".str_repeat('x', 100);
        $this->post('/api/display/lounge/camera-agent/frames', [
            'frames' => ['cam1' => UploadedFile::fake()->createWithContent('cam1.jpg', $jpeg), 'cam2' => UploadedFile::fake()->createWithContent('cam2.jpg', '<html>nu e poză</html>'),
                'altceva' => UploadedFile::fake()->createWithContent('x.jpg', $jpeg)],
            'errors' => json_encode(['cam3' => 'utilizator sau parola gresita']),
        ], $agent)->assertOk()->assertJson(['stored' => 1, 'active' => true]);

        $frame = $this->get('/api/display/lounge/cameras/cam1', $tv)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame($jpeg, $frame->getContent());
        $this->get('/api/display/lounge/cameras/cam2', $tv)->assertNoContent();
        $this->get('/api/display/lounge/cameras/necunoscuta', $tv)->assertNotFound();
        $this->assertStringContainsString('1/4 camere trimise. Probleme: cam3: utilizator sau parola gresita', DisplayScreenResource::cameraAgentStatus($lounge->fresh()));

        // fără televizor care să se uite, pozele se șterg de pe server
        $this->travel(CameraRelay::VIEWER_SECONDS + 5)->seconds();
        $this->getJson('/api/display/lounge/camera-agent/status', $agent)->assertJson(['active' => false]);
        Storage::disk('local')->assertMissing('display-cameras/'.$lounge->id.'/cam1.jpg');

        // managerul vede starea programului în setări și descarcă fișierul de setări din listă
        $this->seed(RolesAndPermissionsSeeder::class);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');
        $manager->saveAppAuthenticationSecret((new Google2FA)->generateSecretKey());
        $this->actingAs($manager);
        $this->get('/admin/display-screens/'.$lounge->id.'/edit')->assertOk()->assertSee('De unde vin imaginile');
        Filament::setCurrentPanel('admin');
        Livewire::test(ListDisplayScreens::class)->callAction(TestAction::make('camera_agent')->table($lounge))->assertFileDownloaded('camere.ini');

        // fișierul de setări pentru recepție are cheia ecranului; cheia veche nu mai merge
        $ini = DisplayScreenResource::cameraAgentIni($lounge, 'awc_cheie-noua');
        $this->assertStringContainsString('cheie = "awc_cheie-noua"', $ini);
        $this->assertStringContainsString('cam2 = "http://192.168.1.64/ISAPI/Streaming/channels/202/picture"', $ini);
        app(CameraRelay::class)->issueAgentToken($lounge);
        $this->getJson('/api/display/lounge/camera-agent/status', $agent)->assertUnauthorized();
    }
}
