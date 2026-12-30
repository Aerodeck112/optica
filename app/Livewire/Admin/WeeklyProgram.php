<?php

namespace App\Livewire\Admin;

use App\Domain\Scheduling\AffectedAppointments;
use App\Domain\Scheduling\WorkingWindows;
use App\Models\Location;
use App\Models\LocationSpecialist;
use App\Models\Schedule;
use App\Models\ScheduleSegment;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Program săptămânal (D-031): the hours of every doctor of a location for ONE week, typed by hand.
 * It is stored as a schedule flagged "weekly" that replaces the basic schedule for that week only;
 * the weeks after it return to the basic schedule on their own.
 */
class WeeklyProgram extends Component
{
    #[Url]
    public ?int $locationId = null;

    /** Monday of the displayed week (Y-m-d). */
    #[Url]
    public string $week = '';

    /** @var array<int, array<int, string>> specialist id => weekday => "9:00-12:00, 14-16" */
    public array $grid = [];

    /** @var array<int, array<int, string>> what was loaded, to save only the rows that changed */
    public array $original = [];

    public function boot(): void
    {
        $this->authorize('schedules.manage');
    }

    public function mount(): void
    {
        $tz = config('optica.clinic_timezone');
        $this->week = CarbonImmutable::parse($this->week ?: now($tz)->toDateString(), $tz)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $locations = $this->locations();
        if (! $this->locationId || ! $locations->contains('id', $this->locationId)) {
            $this->locationId = $locations->first()?->id;
        }
        $this->loadGrid();
    }

    public function updatedLocationId(): void
    {
        $this->resetErrorBag();
        $this->loadGrid();
    }

    public function updatedWeek(): void
    {
        $tz = config('optica.clinic_timezone');
        $this->week = CarbonImmutable::parse($this->week ?: now($tz)->toDateString(), $tz)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $this->resetErrorBag();
        $this->loadGrid();
    }

    public function shiftWeek(int $weeks): void
    {
        $this->week = CarbonImmutable::parse($this->week)->addWeeks($weeks)->toDateString();
        $this->resetErrorBag();
        $this->loadGrid();
    }

    /** The grid shows the hours in force that week (the weekly program if there is one, else the basic schedule). */
    public function loadGrid(): void
    {
        $this->grid = $this->original = $this->hoursOfWeek(CarbonImmutable::parse($this->week));
    }

    /** Takes the hours of the previous week as a starting point; nothing is saved until "Salvează". */
    public function copyPreviousWeek(): void
    {
        $this->grid = $this->hoursOfWeek(CarbonImmutable::parse($this->week)->subWeek());
    }

    public function save(AffectedAppointments $affected): void
    {
        $location = $this->location();
        $monday = CarbonImmutable::parse($this->week);
        $parsed = [];
        $ok = true;
        foreach ($this->specialistIds() as $sid) {
            foreach (range(1, 7) as $day) {
                $text = trim((string) ($this->grid[$sid][$day] ?? ''));
                $ranges = $this->parse($text);
                if ($ranges === null) {
                    $this->addError("grid.$sid.$day", __('catalog.weekly.invalid'));
                    $ok = false;

                    continue;
                }
                $parsed[$sid][$day] = $ranges;
            }
        }
        if (! $ok) {
            return;
        }

        $saved = 0;
        $affectedCount = 0;
        DB::transaction(function () use ($location, $monday, $parsed, &$saved) {
            foreach ($parsed as $sid => $days) {
                $changed = $this->hasWeekly($sid) || collect(range(1, 7))->contains(fn ($d) => trim((string) ($this->grid[$sid][$d] ?? '')) !== ($this->original[$sid][$d] ?? ''));
                if (! $changed) {
                    continue;
                }
                $online = (bool) LocationSpecialist::where(['location_id' => $location->id, 'specialist_id' => $sid])->value('online_enabled');
                Schedule::where(['specialist_id' => $sid, 'location_id' => $location->id, 'is_weekly' => true])
                    ->whereDate('valid_from', $monday->toDateString())->get()->each->delete();
                $schedule = Schedule::create([
                    'specialist_id' => $sid, 'location_id' => $location->id,
                    'name' => 'Săptămâna '.$monday->format('d.m').'–'.$monday->addDays(6)->format('d.m.Y'),
                    'valid_from' => $monday->toDateString(), 'valid_to' => $monday->addDays(6)->toDateString(),
                    'cycle_weeks' => 1, 'cycle_anchor_date' => $monday->toDateString(),
                    'is_active' => true, 'is_weekly' => true, 'updated_by' => auth()->id(),
                ]);
                foreach ($days as $weekday => $ranges) {
                    foreach (array_values($ranges) as $i => [$from, $to]) {
                        $schedule->segments()->create([
                            'cycle_week' => 1, 'weekday' => $weekday, 'segment' => ScheduleSegment::SEGMENTS[$i],
                            'start_time' => $from, 'end_time' => $to, 'slot_minutes' => null, 'online_enabled' => $online,
                        ]);
                    }
                }
                $saved++;
            }
        });

        foreach ($this->specialistIds() as $sid) {
            $affectedCount += $affected->find($sid, $location->id, $monday->startOfDay(), $monday->addWeek())->count();
        }
        app(AuditLogger::class)->log('schedules.weekly_saved', $location, ['week' => $this->week, 'specialists' => $saved, 'affected_appointments' => $affectedCount], locationId: $location->id);

        $this->loadGrid();
        $message = $saved ? __('catalog.weekly.saved', ['count' => $saved]) : __('catalog.weekly.nothing_changed');
        if ($affectedCount) {
            $message .= ' '.trans_choice('catalog.weekly.affected', $affectedCount, ['count' => $affectedCount]);
        }
        $this->dispatch('notify', message: $message);
    }

    /** Deletes the weekly programs of this week: the basic schedule applies again. */
    public function resetWeek(): void
    {
        $location = $this->location();
        $monday = CarbonImmutable::parse($this->week);
        Schedule::where(['location_id' => $location->id, 'is_weekly' => true])->whereDate('valid_from', $monday->toDateString())->get()->each->delete();
        app(AuditLogger::class)->log('schedules.weekly_reset', $location, ['week' => $this->week], locationId: $location->id);
        $this->loadGrid();
        $this->dispatch('notify', message: __('catalog.weekly.reset_done'));
    }

    private function location(): Location
    {
        $location = Location::findOrFail($this->locationId);
        abort_unless(auth()->user()->can('schedules.manage', $location->id), 403);

        return $location;
    }

    private function locations()
    {
        return Location::where('is_active', true)->orderBy('sort_order')->get()->filter(fn ($l) => auth()->user()->can('schedules.manage', $l->id))->values();
    }

    /** @return list<int> */
    private function specialistIds(): array
    {
        return $this->linked()->pluck('specialist_id')->map(fn ($v) => (int) $v)->all();
    }

    private function linked()
    {
        return LocationSpecialist::with('specialist')
            ->where(['location_id' => $this->locationId, 'is_active' => true])
            ->get()->filter(fn ($ls) => $ls->specialist && $ls->specialist->is_active)
            ->sortBy(fn ($ls) => $ls->specialist->display_name)->values();
    }

    private function hasWeekly(int $specialistId): bool
    {
        return Schedule::where(['specialist_id' => $specialistId, 'location_id' => $this->locationId, 'is_weekly' => true])
            ->whereDate('valid_from', $this->week)->exists();
    }

    /** @return array<int, array<int, string>> */
    private function hoursOfWeek(CarbonImmutable $monday): array
    {
        if (! $this->locationId) {
            return [];
        }
        $windows = app(WorkingWindows::class);
        $tz = $windows->timezone();
        $grid = [];
        foreach ($this->specialistIds() as $sid) {
            $days = $windows->forSpecialist($sid, $this->locationId, $monday, $monday->addDays(6));
            for ($d = 1; $d <= 7; $d++) {
                $date = $monday->addDays($d - 1)->toDateString();
                $grid[$sid][$d] = collect($days[$date] ?? [])
                    ->map(fn ($w) => $w->start->setTimezone($tz)->format('H:i').'-'.$w->end->setTimezone($tz)->format('H:i'))
                    ->implode(', ');
            }
        }

        return $grid;
    }

    /**
     * "9-12, 13:30–15" → [['09:00','12:00'], ['13:30','15:00']]; "" → []; null when it cannot be read.
     *
     * @return list<array{string, string}>|null
     */
    public function parse(string $text): ?array
    {
        $text = trim($text);
        if ($text === '' || preg_match('/^(-|–|liber|free)$/iu', $text)) {
            return [];
        }
        $out = [];
        foreach (preg_split('/\s*(?:,|;|\bși\b|\bsi\b)\s*/iu', $text) as $part) {
            if (! preg_match('/^(\d{1,2})(?:[:.](\d{2}))?\s*[-–—]\s*(\d{1,2})(?:[:.](\d{2}))?$/u', trim($part), $m)) {
                return null;
            }
            $from = sprintf('%02d:%02d', $m[1], $m[2] ?? 0);
            $to = sprintf('%02d:%02d', $m[3], $m[4] ?? 0);
            if ((int) $m[1] > 23 || (int) $m[3] > 23 || (int) ($m[2] ?? 0) > 59 || (int) ($m[4] ?? 0) > 59 || $to <= $from) {
                return null;
            }
            $out[] = [$from, $to];
        }
        usort($out, fn ($a, $b) => $a[0] <=> $b[0]);
        for ($i = 1; $i < count($out); $i++) {
            if ($out[$i][0] < $out[$i - 1][1]) {
                return null;
            }
        }

        return count($out) > count(ScheduleSegment::SEGMENTS) ? null : $out;
    }

    public function render()
    {
        $monday = CarbonImmutable::parse($this->week);
        $locations = $this->locations();

        return view('livewire.admin.weekly-program', [
            'locations' => $locations,
            'location' => $locations->firstWhere('id', $this->locationId),
            'rows' => $this->locationId ? $this->linked() : collect(),
            'days' => collect(range(1, 7))->map(fn ($d) => ['n' => $d, 'date' => $monday->addDays($d - 1)]),
            'weeklyIds' => $this->locationId
                ? Schedule::where(['location_id' => $this->locationId, 'is_weekly' => true])->whereDate('valid_from', $this->week)->pluck('specialist_id')->all()
                : [],
            'monday' => $monday,
        ])->layout('components.layouts.crm')->title(__('catalog.weekly.title'));
    }
}
