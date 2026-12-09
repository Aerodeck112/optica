<?php

namespace Tests\Feature\Booking;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\BookingReport;
use App\Filament\Widgets\TrendChart;
use App\Filament\Widgets\VoucherReport;
use App\Filament\Widgets\WeekChart;
use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\ActivityReport;
use App\Modules\Loyalty\Models\Voucher;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\BookingFixtures;
use Tests\TestCase;

class ActivityReportTest extends TestCase
{
    use BookingFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // miercuri, 9 decembrie 2026
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-09 10:00', 'Europe/Bucharest'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function booking(string $date, string $time, string $status = 'confirmed', int $participants = 4): Booking
    {
        $start = LocalTime::fromLocal($date, $time);

        return Booking::query()->forceCreate(['code' => strtoupper(Str::random(8)), 'starts_at' => $start, 'ends_at' => $start->addHour(), 'status' => $status,
            'participants' => $participants, 'contact_name' => 'Client Exemplu', 'contact_email' => 'client@example.test']);
    }

    private function voucher(string $status, string $origin = 'sale', ?string $validUntil = null): void
    {
        Voucher::query()->forceCreate(['code' => strtoupper(Str::random(10)), 'type' => 'value', 'initial_value_minor' => 10000, 'balance_minor' => 10000,
            'valid_from' => '2026-11-01', 'valid_until' => $validUntil ?? '2027-05-01', 'status' => $status, 'origin' => $origin]);
    }

    public function test_bookings_are_counted_by_play_day_in_romanian_time_without_requests_or_cancellations(): void
    {
        $this->booking('2026-12-07', '00:30');              // luni, imediat după miezul nopții (duminică 22:30 UTC)
        $this->booking('2026-12-12', '18:00', 'pending', 6); // sâmbătă
        $this->booking('2026-12-13', '23:30', 'completed');  // duminică seara (în UTC e deja luni)
        $this->booking('2026-12-10', '12:00', 'request');
        $this->booking('2026-12-11', '12:00', 'cancelled');
        $this->booking('2026-12-02', '15:00', 'completed', 2); // săptămâna trecută
        $this->booking('2026-11-20', '15:00', 'no_show', 3);   // luna trecută

        $report = app(ActivityReport::class);
        [$from, $until] = $report->week();

        $this->assertSame(['bookings' => 3, 'participants' => 14], $report->between($from, $until));
        $this->assertSame([1, 0, 0, 0, 0, 1, 1], $report->perDay());
        $this->assertSame([0, 0, 1, 0, 0, 0, 0], $report->perDay(1));
        [$monthStart, $monthEnd] = $report->month();
        $this->assertSame(4, $report->between($monthStart, $monthEnd)['bookings']);

        $total = $report->total();
        $this->assertSame(5, $total['bookings']);
        $this->assertSame(19, $total['participants']);
        $this->assertSame(1, $total['upcoming']);
        $this->assertSame(1, $total['requests']);
        $this->assertSame(1, $total['cancelled']);
        $this->assertSame('2026-11-20', $total['first']->toDateString());
        $this->assertSame(['label' => '07.12', 'bookings' => 3, 'participants' => 14], $report->weeks(12)[11]);
    }

    public function test_vouchers_show_sold_active_used_and_soon_expiring(): void
    {
        $this->voucher('active');
        $this->voucher('active', 'sale', '2026-12-20');
        $this->voucher('redeemed');
        $this->voucher('cancelled');
        $this->voucher('active', 'promo');

        $this->assertSame(['sold' => 3, 'sold_month' => 3, 'online_value_minor' => 0, 'active' => 3, 'redeemed' => 1, 'expiring' => 1], app(ActivityReport::class)->vouchers());
    }

    public function test_the_manager_sees_the_report_on_the_first_page_of_the_panel(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');
        $this->booking('2026-12-12', '18:00');
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($manager)->test(Dashboard::class)->assertSeeLivewire(BookingReport::class)->assertSeeLivewire(WeekChart::class)->assertSeeLivewire(TrendChart::class);
        Livewire::actingAs($manager)->test(BookingReport::class)->assertSee('Săptămâna aceasta')->assertSee('Total programări');
        Livewire::actingAs($manager)->test(VoucherReport::class)->assertSee('Vouchere vândute');
    }
}
