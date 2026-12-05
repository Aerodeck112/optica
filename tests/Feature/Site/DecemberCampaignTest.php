<?php

namespace Tests\Feature\Site;

use App\Http\View\SiteComposer;
use App\Modules\Booking\Services\PricingService;
use App\Modules\Catalog\Models\Package;
use App\Modules\Cms\Models\Page;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DecemberCampaignTest extends TestCase
{
    use RefreshDatabase;

    private Package $session;

    private Package $birthday;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-05 12:00', 'Europe/Bucharest'));
        Page::query()->create(['key' => 'home', 'template' => 'blocks', 'slug' => ['ro' => ''], 'title' => ['ro' => 'Acasă'], 'blocks' => ['ro' => []],
            'published_locales' => ['ro'], 'status' => 'published', 'published_at' => '2026-10-01 00:00:00']);
        $this->session = $this->package('sesiune-vr', 'per_person', 9000);
        $this->birthday = $this->package('aniversare', 'flat', 90000);

        (require database_path('migrations/2026_12_05_163556_start_december_campaign.php'))->up();
        Cache::flush();
        SiteComposer::flush();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function package(string $slug, string $model, int $price): Package
    {
        return Package::query()->create(['slug' => ['ro' => $slug], 'name' => ['ro' => 'Pachet '.$slug], 'type' => 'session', 'pricing_model' => $model,
            'price_minor' => $price, 'max_participants' => 8, 'slot_minutes' => 60, 'is_active' => true, 'published_locales' => ['ro']]);
    }

    public function test_sessions_played_in_december_cost_75_lei_per_participant_and_other_months_keep_90(): void
    {
        $pricing = app(PricingService::class);

        $december = $pricing->quote($this->session, CarbonImmutable::parse('2026-12-31 20:00', 'Europe/Bucharest'), 2);
        $this->assertSame(15000, $december->totalMinor);
        $this->assertSame('Campanie decembrie', $december->priceRule);

        $this->assertSame(18000, $pricing->quote($this->session, CarbonImmutable::parse('2027-01-01 12:00', 'Europe/Bucharest'), 2)->totalMinor);
        $this->assertCount(0, $this->birthday->priceRules);
    }

    public function test_the_booking_page_shows_the_old_price_crossed_out_until_the_campaign_ends(): void
    {
        $this->get('/rezervare')->assertOk()
            ->assertSee('<del><span class="visually-hidden">Preț vechi: </span>90 lei</del>', false)
            ->assertSee('75 lei / participant')
            ->assertSee('Campanie decembrie, până pe 31 decembrie');

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-01 09:00', 'Europe/Bucharest'));
        $this->get('/rezervare')->assertOk()->assertDontSee('<del>', false)->assertDontSee('Campanie decembrie');
    }

    public function test_the_popup_shows_the_campaign_with_the_days_left_in_december(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('class="cal-pop"', false)
            ->assertSee('Campania de decembrie')
            ->assertSee('75 lei')
            ->assertSee('90 lei')
            ->assertSee('Mai sunt 27 de zile')
            ->assertSee('<li class="is-today">5</li>', false)
            ->assertSee('<li class="is-past">4</li>', false);

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-01 09:00', 'Europe/Bucharest'));
        SiteComposer::flush();
        $this->get('/')->assertOk()->assertDontSee('id="promo-popup"', false);
    }
}
