<?php

namespace Tests\Feature\Crm;

use App\Domain\Scheduling\BookingService;
use App\Enums\AppointmentSource;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SchedulingFixtures;
use Tests\TestCase;

class CalendarPrintTest extends TestCase
{
    use RefreshDatabase, SchedulingFixtures;

    private const TZ = 'Europe/Bucharest';

    public function test_the_schedule_prints_as_a_pdf_only_for_locations_the_user_may_see(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-02 07:00', self::TZ));
        $location = $this->makeLocation();
        $other = $this->makeLocation();
        $specialist = $this->makeSpecialist(['display_name' => 'Dr. Demo Tipar']);
        $service = $this->makeService(['default_duration' => 30]);
        $offering = $this->makeOffering($location, $specialist, $service);
        $this->makeSchedule($location, $specialist, [1 => [['09:00', '12:00']]]);
        app(BookingService::class)->book($offering, ['starts_at' => CarbonImmutable::parse('2026-11-02 10:00', self::TZ), 'source' => AppointmentSource::Reception,
            'contact_name' => 'Pacient Tipărit', 'contact_phone' => '0700 111 222']);
        $this->signIn($this->staff('reception', [], [$location->id]));

        $response = $this->get(route('crm.calendar.print', ['loc' => $location->id, 'date' => '2026-11-02', 'range' => 'week']));
        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'calendar.printed', 'location_id' => $location->id]);

        $this->get(route('crm.calendar.print', ['loc' => $other->id, 'date' => '2026-11-02']))->assertForbidden();
    }

    public function test_guests_go_to_the_login_and_the_calendar_offers_the_print_button(): void
    {
        $this->get('/crm/calendar/print?loc=1')->assertRedirect(route('crm.login'));

        $location = $this->makeLocation();
        $this->signIn($this->staff('reception', [], [$location->id]));
        $this->get(route('crm.calendar', ['loc' => $location->id]))->assertOk()->assertSee('Tipărește programul');
    }
}
