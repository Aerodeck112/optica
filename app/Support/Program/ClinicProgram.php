<?php

namespace App\Support\Program;

use App\Models\Location;
use App\Models\LocationSpecialist;
use App\Models\Schedule;
use App\Models\Specialist;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The basic weekly program of the doctors, as given by the clinic (D-031).
 * Only what the clinic supplied is loaded: names, locations and hours. Nothing is published on the site,
 * online booking stays off and no services are assigned – the administrator does that.
 * Running it again changes nothing that already exists (an existing schedule is never overwritten).
 *
 * Not loaded on purpose: the "alternativ" cells of the Trandafirilor poster (Bódi Ildikó, Dr. Petrea
 * Alexandra on Wednesday) and the Republicii and Poștei programs (to be given later).
 */
class ClinicProgram
{
    private const SEGMENTS = ['morning', 'before_noon', 'afternoon', 'evening', 'extra_1', 'extra_2'];

    /** @return array<string, list<array{name: string, type: string, days: array<int, list<array{string, string}>>}>> */
    public static function data(): array
    {
        $oph = 'ophthalmologist';
        $opt = 'optometrist';

        return [
            // Str. Gheorghe Doja
            'tgm-gheorghe-doja-64' => [
                ['name' => 'Bódi Ildikó', 'type' => $opt, 'days' => [1 => [['08:30', '12:00']], 2 => [['09:00', '11:00']], 4 => [['09:00', '12:00']], 5 => [['11:30', '13:00']]]],
                ['name' => 'Dr. Baricz Anna', 'type' => $oph, 'days' => [1 => [['13:00', '15:00']], 3 => [['09:00', '12:00']]]],
                ['name' => 'Dr. Zait Natalia', 'type' => $oph, 'days' => [2 => [['12:00', '14:00']], 4 => [['12:00', '14:00']]]],
                ['name' => 'Dr. Istratuc', 'type' => $oph, 'days' => [2 => [['14:00', '16:00']]]],
            ],
            // Fortuna
            'tgm-fortuna' => [
                ['name' => 'Dr. Petrea Alexandra', 'type' => $oph, 'days' => [1 => [['14:00', '16:00']], 2 => [['14:30', '16:30']]]],
                ['name' => 'Dr. Baricz Anna', 'type' => $oph, 'days' => [2 => [['09:00', '11:00']]]],
                ['name' => 'Ormenișan Delia', 'type' => $oph, 'days' => [3 => [['14:30', '16:00']], 4 => [['14:30', '16:00']], 5 => [['14:30', '16:00']]]],
            ],
            // Reghin
            'reghin-scolii-11' => [
                ['name' => 'Dr. Popa Camelia', 'type' => $oph, 'days' => [1 => [['12:30', '15:00']], 2 => [['11:00', '15:00']]]],
                ['name' => 'Dr. Rotar Simona', 'type' => $oph, 'days' => [5 => [['09:30', '14:00']]]],
                ['name' => 'Jeremiás Zoltán', 'type' => $opt, 'days' => [4 => [['09:30', '13:30']]]],
                ['name' => 'Dan Laura', 'type' => $opt, 'days' => [1 => [['08:00', '12:00']], 2 => [['08:00', '10:00']], 3 => [['08:30', '16:30']], 4 => [['14:00', '16:30']], 5 => [['08:00', '09:00'], ['14:00', '16:00']]]],
            ],
            // Piața Trandafirilor (poster "Programul medicilor oftalmologi")
            'tgm-trandafirilor-53' => [
                ['name' => 'Dr. Baricz Anna', 'type' => $oph, 'days' => [1 => [['09:00', '11:00']]]],
                ['name' => 'Dr. Zait Natalia', 'type' => $oph, 'days' => [1 => [['12:00', '18:00']], 2 => [['15:00', '18:00']], 3 => [['09:00', '14:00']], 4 => [['15:00', '18:00']], 5 => [['12:00', '17:00']]]],
                ['name' => 'Jeremiás László', 'type' => $opt, 'days' => [2 => [['10:00', '14:00']], 4 => [['10:00', '14:00']]]],
                ['name' => 'Bódi Ildikó', 'type' => $opt, 'days' => [5 => [['09:00', '11:00']]]],
            ],
        ];
    }

    /** @return array{specialists: int, schedules: int} what was created */
    public function load(): array
    {
        $created = ['specialists' => 0, 'schedules' => 0];
        $tz = config('optica.clinic_timezone', 'Europe/Bucharest');
        $monday = now($tz)->startOfWeek();

        DB::transaction(function () use (&$created, $tz, $monday) {
            foreach (self::data() as $locationCode => $people) {
                $location = Location::firstWhere('code', $locationCode);
                if ($location === null) {
                    continue;
                }
                foreach ($people as $p) {
                    $specialist = Specialist::withTrashed()->firstWhere('code', $this->code($p['name']));
                    if ($specialist === null) {
                        $specialist = Specialist::create([
                            'code' => $this->code($p['name']), 'display_name' => $p['name'], 'type' => $p['type'],
                            'is_active' => true, 'is_public' => false, 'content' => ['ro' => [], 'hu' => []],
                        ]);
                        $created['specialists']++;
                    }
                    if ($specialist->trashed()) {
                        continue; // deleted on purpose by the administrator
                    }
                    LocationSpecialist::firstOrCreate(
                        ['location_id' => $location->id, 'specialist_id' => $specialist->id],
                        ['is_active' => true, 'online_enabled' => false],
                    );
                    if (Schedule::where(['specialist_id' => $specialist->id, 'location_id' => $location->id, 'is_weekly' => false])->exists()) {
                        continue;
                    }
                    $schedule = Schedule::create([
                        'specialist_id' => $specialist->id, 'location_id' => $location->id, 'name' => 'Program de bază',
                        'valid_from' => $monday->toDateString(), 'cycle_weeks' => 1, 'cycle_anchor_date' => $monday->toDateString(),
                        'is_active' => true, 'is_weekly' => false,
                    ]);
                    foreach ($p['days'] as $weekday => $ranges) {
                        foreach (array_values($ranges) as $i => [$from, $to]) {
                            $schedule->segments()->create([
                                'cycle_week' => 1, 'weekday' => $weekday, 'segment' => self::SEGMENTS[$i],
                                'start_time' => $from, 'end_time' => $to, 'slot_minutes' => null, 'online_enabled' => false,
                            ]);
                        }
                    }
                    $created['schedules']++;
                }
            }
        });

        return $created;
    }

    private function code(string $name): string
    {
        return 'prog-'.Str::slug($name);
    }
}
