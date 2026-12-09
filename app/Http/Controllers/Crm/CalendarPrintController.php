<?php

namespace App\Http\Controllers\Crm;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\RendersPdf;
use App\Models\Appointment;
use App\Models\Location;
use App\Models\Specialist;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The printed schedule: the appointments of one location for a day, a week or a month, optionally for one
 * specialist, as a PDF the browser opens for printing. The same right and the same location scope as the
 * calendar apply; every print is journaled because the sheet carries names and phone numbers.
 */
class CalendarPrintController extends Controller
{
    use RendersPdf;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $tz = config('optica.clinic_timezone');
        $locationId = (int) $request->query('loc');
        abort_unless($locationId && $user->can('appointments.view', $locationId), 403);
        $location = Location::findOrFail($locationId);

        $date = (string) $request->query('date');
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? CarbonImmutable::parse($date, $tz) : CarbonImmutable::now($tz);
        $range = in_array($request->query('range'), ['day', 'week', 'month'], true) ? $request->query('range') : 'day';
        [$from, $to] = match ($range) {
            'week' => [$day->startOfWeek(CarbonImmutable::MONDAY), $day->startOfWeek(CarbonImmutable::MONDAY)->addDays(6)],
            'month' => [$day->startOfMonth(), $day->endOfMonth()->startOfDay()],
            default => [$day->startOfDay(), $day->startOfDay()],
        };

        $filter = in_array($request->query('st'), ['active', 'cancelled', 'all'], true) ? $request->query('st') : 'active';
        $statuses = match ($filter) {
            'all' => array_map(fn ($s) => $s->value, AppointmentStatus::cases()),
            'cancelled' => [AppointmentStatus::Cancelled->value, AppointmentStatus::NoShow->value, AppointmentStatus::Expired->value],
            default => array_diff(AppointmentStatus::blockingValues(), [AppointmentStatus::Held->value]),
        };
        $specialist = $request->query('sp') ? Specialist::find((int) $request->query('sp')) : null;

        $appointments = Appointment::query()
            ->with(['patient', 'service', 'specialist'])
            ->where('location_id', $location->id)
            ->whereIn('status', $statuses)
            ->where('starts_at', '>=', $from->startOfDay()->utc())
            ->where('starts_at', '<', $to->addDay()->startOfDay()->utc())
            ->when($specialist, fn ($q) => $q->where('specialist_id', $specialist->id))
            ->orderBy('starts_at')
            ->get();

        // Day → specialist → rows, in time order.
        $days = $appointments->groupBy(fn ($a) => CarbonImmutable::instance($a->starts_at)->setTimezone($tz)->toDateString())
            ->map(fn ($dayRows) => $dayRows->groupBy(fn ($a) => $a->specialist?->display_name ?? '—')->sortKeys());

        app(AuditLogger::class)->log('calendar.printed', null, [
            'location_id' => $location->id, 'range' => $range, 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'specialist_id' => $specialist?->id, 'count' => $appointments->count(),
        ], null, $location->id);

        $locale = $this->locale($request);

        return $this->pdf('pdf.schedule', [
            'location' => $location,
            'from' => $from,
            'to' => $to,
            'range' => $range,
            'filter' => $filter,
            'specialist' => $specialist,
            'days' => $days,
            'total' => $appointments->count(),
            'printedBy' => $user->name,
        ], $locale, 'program-'.$location->code.'-'.$from->format('Ymd').($range === 'day' ? '' : '-'.$to->format('Ymd')));
    }
}
