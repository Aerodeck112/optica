<?php

namespace Tests\Feature\Loyalty;

use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingData;
use App\Modules\Booking\Services\BookingException;
use App\Modules\Booking\Services\BookingService;
use App\Modules\Catalog\Models\Package;
use App\Modules\Catalog\Models\PriceRule;
use App\Modules\Loyalty\Models\Voucher;
use App\Modules\Loyalty\Services\VoucherOrderService;
use App\Modules\Loyalty\Services\VoucherService;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Database\Seeders\BaseDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BookingFixtures;
use Tests\TestCase;

class VoucherAtBookingTest extends TestCase
{
    use BookingFixtures, RefreshDatabase;

    private Package $session;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-09 08:00:00', 'UTC'));
        $this->seed(BaseDataSeeder::class);
        $this->seedSchedule();
        $this->setting('booking.min_lead_minutes', 60);
        $this->session = $this->package($this->arena(), ['price_minor' => 9000, 'slug' => ['ro' => 'sesiune-vr']]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function voucher(array $attributes = []): Voucher
    {
        return app(VoucherService::class)->issue($attributes + [
            'type' => 'package', 'package_id' => $this->session->id, 'package_participants' => 2, 'allows_partial_use' => false,
            'valid_until' => '2027-06-09', 'code' => 'AWTEST22',
        ]);
    }

    private function book(int $participants, ?string $code = 'aw-test-22', string $date = '2026-12-12'): Booking
    {
        return app(BookingService::class)->create(new BookingData(
            package: $this->session, startsAt: LocalTime::fromLocal($date, '15:00'), participants: $participants,
            contactName: 'Client Fictiv', contactEmail: 'client@example.test', contactPhone: null, source: 'web',
            paymentMethod: 'online', promoCode: $code,
        ))['booking'];
    }

    public function test_gift_vouchers_are_sold_at_the_campaign_price_with_the_regular_price_crossed_out(): void
    {
        PriceRule::query()->create(['package_id' => $this->session->id, 'label' => 'Decembrie', 'price_minor' => 7500, 'valid_from' => '2026-12-01', 'valid_until' => '2026-12-31', 'priority' => 1, 'is_active' => true]);

        $product = app(VoucherOrderService::class)->products()['doi'];
        $this->assertSame([15000, 18000, '31.12.2026'], [$product['price_minor'], $product['old_price_minor'], $product['offer_until']]);

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-05 08:00:00', 'UTC'));
        $product = app(VoucherOrderService::class)->products()['doi'];
        $this->assertSame([18000, null], [$product['price_minor'], $product['old_price_minor']]);
    }

    public function test_a_package_voucher_pays_for_its_people_and_the_rest_is_paid_on_site(): void
    {
        $this->voucher();
        $quote = ['package_id' => $this->session->id, 'participants' => 3, 'starts_at' => LocalTime::fromLocal('2026-12-12', '15:00')->toIso8601String(), 'promo_code' => 'awtest22'];
        $this->postJson('/api/booking/quote', $quote)->assertOk()
            ->assertJsonPath('discount.label', 'Voucher AWTEST22 — sesiune pentru 2 pers.')
            ->assertJsonPath('total', '90 lei')
            ->assertJsonPath('promo_note', __('site.voucher_code.rest_note'));

        $booking = $this->book(3);

        $this->assertSame(['confirmed', 27000, 0, 18000, 9000], [$booking->status, $booking->total_minor, $booking->discount_minor, $booking->paid_minor, $booking->balanceMinor()]);
        $this->assertSame('voucher', $booking->payments()->sole()->method);
        $this->assertSame('redeemed', Voucher::query()->sole()->status);

        $this->assertStringContainsString('deja folosit', $this->refusal(fn () => $this->book(2, date: '2026-12-13')));
    }

    public function test_cancelling_the_booking_gives_the_voucher_back(): void
    {
        $this->voucher();
        $booking = $this->book(2);
        $this->assertSame([18000, 0], [$booking->paid_minor, $booking->balanceMinor()]);

        app(BookingService::class)->cancel($booking, 'Clientul nu mai poate veni', 'customer');

        $this->assertSame('active', Voucher::query()->sole()->status);
        $this->assertSame(18000, (int) $booking->fresh()->refunded_minor);
        $this->assertSame('confirmed', $this->book(2, date: '2026-12-14')->status);
    }

    public function test_a_value_voucher_covers_up_to_its_balance_and_wrong_vouchers_are_refused(): void
    {
        $this->voucher(['type' => 'value', 'initial_value_minor' => 5000, 'allows_partial_use' => true, 'package_id' => null, 'package_participants' => null, 'code' => 'VALOARE50']);
        $booking = $this->book(2, 'VALOARE50');
        $this->assertSame([5000, 13000], [$booking->paid_minor, $booking->balanceMinor()]);
        $this->assertSame(0, (int) Voucher::query()->where('code', 'VALOARE50')->value('balance_minor'));

        $other = $this->package($this->arena(['name' => 'Arena 2']), ['name' => ['ro' => 'Arena privată']]);
        $this->voucher(['package_id' => $other->id, 'code' => 'ALTPACHET']);
        $this->assertStringContainsString('Arena privată', $this->refusal(fn () => $this->book(2, 'ALTPACHET')));

        $this->voucher(['code' => 'EXPIRAIN', 'valid_until' => '2026-12-20']);
        $this->assertStringContainsString('20.12.2026', $this->refusal(fn () => $this->book(2, 'EXPIRAIN', '2026-12-22')));
    }

    private function refusal(callable $attempt): string
    {
        try {
            $attempt();
        } catch (BookingException $e) {
            $this->assertSame('promo_code', $e->reason);

            return $e->getMessage();
        }
        $this->fail('Voucherul trebuia refuzat.');
    }
}
