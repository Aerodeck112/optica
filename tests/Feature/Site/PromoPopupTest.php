<?php

namespace Tests\Feature\Site;

use App\Http\View\SiteComposer;
use App\Modules\Cms\Models\Page;
use App\Modules\Core\Settings\SettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoPopupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Page::query()->create(['key' => 'home', 'template' => 'blocks', 'slug' => ['ro' => ''], 'title' => ['ro' => 'Acasă'], 'blocks' => ['ro' => []],
            'published_locales' => ['ro'], 'status' => 'published', 'published_at' => '2026-10-01 00:00:00']);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function setting(string $key, mixed $value): void
    {
        app(SettingsRepository::class)->set($key, $value);
        SiteComposer::flush();
    }

    public function test_the_sunset_look_shows_the_texts_from_the_settings_but_not_on_the_booking_page(): void
    {
        $this->setting('site.promo_popup_style', 'sunset');
        $this->setting('site.promo_popup_title', 'GTA VI');
        $this->setting('site.promo_popup_until', null);

        $this->get('/')->assertOk()->assertSee('class="gta-pop"', false)->assertSee('GTA VI');
        $this->get('/rezervare')->assertOk()->assertDontSee('id="promo-popup"', false);
    }

    public function test_the_texts_come_from_the_settings_and_the_popup_stops_after_its_end_date_or_when_turned_off(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-23 12:00', 'Europe/Bucharest'));
        $this->setting('site.promo_popup_price', '12 lei / oră');
        $this->setting('site.promo_popup_link', 'javascript:alert(1)');
        $this->setting('site.promo_popup_until', '2026-11-23');

        $this->get('/')->assertOk()->assertSee('12 lei / oră')->assertDontSee('javascript:', false)->assertSee('href="'.url('/rezervare').'"', false);

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-24 09:00', 'Europe/Bucharest'));
        SiteComposer::flush();
        $this->get('/')->assertOk()->assertDontSee('id="promo-popup"', false);

        $this->setting('site.promo_popup_until', null);
        $this->setting('site.promo_popup', false);
        $this->get('/')->assertOk()->assertDontSee('id="promo-popup"', false);
    }
}
