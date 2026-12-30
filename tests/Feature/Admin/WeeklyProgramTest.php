<?php

namespace Tests\Feature\Admin;

use App\Domain\Scheduling\AvailabilityService;
use App\Livewire\Admin\WeeklyProgram;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\Specialist;
use App\Support\Program\ClinicProgram;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\SchedulingFixtures;
use Tests\TestCase;

class WeeklyProgramTest extends TestCase
{
    use RefreshDatabase, SchedulingFixtures;

    private const TZ = 'Europe/Bucharest';

    protected function setUp(): void
    {
        parent::setUp();
        // Monday 2 November 2026.
        $this->travelTo(CarbonImmutable::parse('2026-11-02 07:00', self::TZ));
    }

    private function times(object $offering, string $date): array
    {
        $day = CarbonImmutable::parse($date, self::TZ);

        return array_map(fn ($s) => $s['starts_at']->setTimezone(self::TZ)->format('H:i'),
            app(AvailabilityService::class)->slots($offering->fresh(), $day, $day, false));
    }

    public function test_the_step_of_the_location_is_the_default_grid(): void
    {
        $location = $this->makeLocation(['slot_minutes' => 30]);
        $specialist = $this->makeSpecialist();
        $offering = $this->makeOffering($location, $specialist, $this->makeService(['default_duration' => 30]));
        $this->makeSchedule($location, $specialist, [1 => [['09:00', '11:00']]], [], ['slot_minutes' => null]);

        $this->assertSame(['09:00', '09:30', '10:00', '10:30'], $this->times($offering, '2026-11-02'));

        $location->update(['slot_minutes' => 20]);
        $this->assertSame(['09:00', '09:20', '09:40', '10:00', '10:20'], $this->times($offering, '2026-11-02'));
    }

    public function test_a_weekly_program_replaces_the_basic_schedule_for_that_week_only(): void
    {
        $location = $this->makeLocation(['slot_minutes' => 30]);
        $specialist = $this->makeSpecialist();
        $offering = $this->makeOffering($location, $specialist, $this->makeService(['default_duration' => 30]));
        $this->makeSchedule($location, $specialist, [1 => [['09:00', '10:00']], 2 => [['09:00', '10:00']]], [], ['slot_minutes' => null]);
        $admin = $this->staff('operations_admin', ['all_locations' => true]);
        $this->actingAs($admin);

        Livewire::test(WeeklyProgram::class, ['locationId' => $location->id, 'week' => '2026-11-04'])
            ->assertSet('week', '2026-11-02')
            ->assertSet("grid.{$specialist->id}.1", '09:00-10:00')
            ->set("grid.{$specialist->id}.1", '14-16')
            ->set("grid.{$specialist->id}.2", '')
            ->call('save')->assertHasNoErrors();

        // This week: the typed hours; Tuesday is free. Next week: back to the basic schedule.
        $this->assertSame(['14:00', '14:30', '15:00', '15:30'], $this->times($offering, '2026-11-02'));
        $this->assertSame([], $this->times($offering, '2026-11-03'));
        $this->assertSame(['09:00', '09:30'], $this->times($offering, '2026-11-09'));
        $weekly = Schedule::where('is_weekly', true)->firstOrFail();
        $this->assertSame('2026-11-02', $weekly->valid_from->toDateString());
        $this->assertSame('2026-11-08', $weekly->valid_to->toDateString());

        // Saving again replaces it; resetting returns to the basic schedule.
        Livewire::test(WeeklyProgram::class, ['locationId' => $location->id, 'week' => '2026-11-02'])
            ->set("grid.{$specialist->id}.1", '10-11')->call('save');
        $this->assertSame(1, Schedule::where('is_weekly', true)->count());
        $this->assertSame(['10:00', '10:30'], $this->times($offering, '2026-11-02'));
        Livewire::test(WeeklyProgram::class, ['locationId' => $location->id, 'week' => '2026-11-02'])->call('resetWeek');
        $this->assertSame(0, Schedule::where('is_weekly', true)->count());
        $this->assertSame(['09:00', '09:30'], $this->times($offering, '2026-11-02'));
    }

    public function test_copying_the_previous_week_and_unchanged_rows(): void
    {
        $location = $this->makeLocation();
        $specialist = $this->makeSpecialist();
        $this->makeOffering($location, $specialist, $this->makeService());
        $this->makeSchedule($location, $specialist, [1 => [['09:00', '12:00'], ['14:00', '16:00']]], ['valid_from' => '2026-10-01']);
        Schedule::create(['specialist_id' => $specialist->id, 'location_id' => $location->id, 'name' => 'w', 'valid_from' => '2026-10-26', 'valid_to' => '2026-11-01',
            'cycle_weeks' => 1, 'cycle_anchor_date' => '2026-10-26', 'is_weekly' => true])->segments()->create(['weekday' => 3, 'segment' => 'morning', 'start_time' => '08:00', 'end_time' => '09:00']);
        $this->actingAs($this->staff('operations_admin', ['all_locations' => true]));

        $test = Livewire::test(WeeklyProgram::class, ['locationId' => $location->id, 'week' => '2026-11-02'])
            ->assertSet("grid.{$specialist->id}.1", '09:00-12:00, 14:00-16:00');
        $test->call('save');
        $this->assertSame(0, Schedule::where('valid_from', '2026-11-02')->where('is_weekly', true)->count(), 'an untouched week writes nothing');

        $test->call('shiftWeek', -1)->assertSet('week', '2026-10-26')->assertSet("grid.{$specialist->id}.3", '08:00-09:00')
            ->call('shiftWeek', 1)->call('copyPreviousWeek')
            ->assertSet("grid.{$specialist->id}.3", '08:00-09:00')->assertSet("grid.{$specialist->id}.1", '');
    }

    public function test_hours_are_validated_and_only_managers_may_use_the_screen(): void
    {
        $location = $this->makeLocation();
        $specialist = $this->makeSpecialist();
        $this->makeOffering($location, $specialist, $this->makeService());
        $this->actingAs($this->staff('operations_admin', ['all_locations' => true]));

        $program = new WeeklyProgram;
        $this->assertSame([['09:00', '12:00'], ['13:30', '15:00']], $program->parse('9-12, 13.30 – 15'));
        $this->assertSame([], $program->parse('-'));
        $this->assertNull($program->parse('12-9'));
        $this->assertNull($program->parse('9-12, 11-13'));
        $this->assertNull($program->parse('nu stiu'));

        Livewire::test(WeeklyProgram::class, ['locationId' => $location->id])
            ->set("grid.{$specialist->id}.1", 'abc')->call('save')->assertHasErrors("grid.{$specialist->id}.1");

        $this->actingAs($this->staff('reception', [], [$location->id]));
        $this->get(route('admin.weekly-program'))->assertForbidden();
    }

    public function test_the_clinic_program_is_loaded_once_and_never_overwrites(): void
    {
        foreach (['tgm-gheorghe-doja-64', 'tgm-fortuna', 'reghin-scolii-11', 'tgm-trandafirilor-53'] as $i => $code) {
            $this->makeLocation(['code' => $code, 'sort_order' => $i]);
        }

        $first = (new ClinicProgram)->load();
        $this->assertGreaterThan(0, $first['schedules']);
        $baricz = Specialist::where('display_name', 'Dr. Baricz Anna')->firstOrFail();
        $this->assertSame(3, Schedule::where('specialist_id', $baricz->id)->count(), 'one person, three locations');
        $this->assertFalse((bool) $baricz->is_public);
        $this->assertSame('optometrist', Specialist::where('display_name', 'Dan Laura')->value('type'));

        $doja = Location::firstWhere('code', 'tgm-gheorghe-doja-64');
        $bodi = Specialist::where('display_name', 'Bódi Ildikó')->firstOrFail();
        $this->assertSame(4, Schedule::firstWhere(['specialist_id' => $bodi->id, 'location_id' => $doja->id])->segments()->count());

        $second = (new ClinicProgram)->load();
        $this->assertSame(['specialists' => 0, 'schedules' => 0], $second);
    }
}
