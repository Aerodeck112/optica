@php
    $loc = app()->getLocale();
    $period = match ($range) {
        'day' => ucfirst($from->locale($loc)->isoFormat('dddd, D MMMM YYYY')),
        default => $from->locale($loc)->isoFormat('D MMM').' – '.$to->locale($loc)->isoFormat('D MMM YYYY'),
    };
@endphp
<x-pdf-layout :locale="$locale" :logo="$logo" :tz="$tz" :location="$location" :title="__('calendar.print.title')">
    <h1>{{ __('calendar.print.title') }}</h1>
    <table class="meta">
        <tr><td class="muted">{{ __('calendar.print.location') }}</td><td><strong>{{ $location->name($locale) }}</strong></td></tr>
        <tr><td class="muted">{{ __('calendar.print.period') }}</td><td><strong>{{ $period }}</strong></td></tr>
        <tr><td class="muted">{{ __('calendar.print.specialist') }}</td><td>{{ $specialist?->display_name ?? __('calendar.all_specialists') }}</td></tr>
        <tr><td class="muted">{{ __('calendar.print.statuses') }}</td><td>{{ __('calendar.status_filter.'.$filter) }}</td></tr>
        <tr><td class="muted">{{ __('calendar.print.total') }}</td><td>{{ $total }}</td></tr>
    </table>

    @forelse ($days as $date => $bySpecialist)
        @php($dayDate = \Carbon\CarbonImmutable::parse($date, $tz))
        <h2>{{ ucfirst($dayDate->locale($loc)->isoFormat('dddd, D MMMM YYYY')) }} · {{ trans_choice('calendar.print.day_total', $bySpecialist->flatten(1)->count()) }}</h2>
        @foreach ($bySpecialist as $name => $rows)
            <p class="spec"><strong>{{ $name }}</strong></p>
            <table class="data">
                <thead><tr>
                    <th style="width: 15%">{{ __('calendar.print.time') }}</th>
                    <th style="width: 27%">{{ __('calendar.print.patient') }}</th>
                    <th style="width: 17%">{{ __('calendar.print.phone') }}</th>
                    <th>{{ __('calendar.print.service') }}</th>
                    @if ($filter !== 'active')<th style="width: 14%">{{ __('calendar.print.status') }}</th>@endif
                </tr></thead>
                <tbody>
                @foreach ($rows as $a)
                    <tr>
                        <td>{{ $a->starts_at->setTimezone($tz)->format('H:i') }}–{{ $a->ends_at->setTimezone($tz)->format('H:i') }}</td>
                        <td>{{ $a->patient?->fullName() ?? $a->contact_name }}@if ($a->patient) <span class="muted">({{ $a->patient->code }})</span>@endif</td>
                        <td>{{ $a->patient?->phone ?? $a->contact_phone ?? '—' }}</td>
                        <td>{{ $a->service?->name($locale) ?? '—' }}</td>
                        @if ($filter !== 'active')<td>{{ $a->status->label($locale) }}</td>@endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endforeach
    @empty
        <p class="notice">{{ __('calendar.print.none') }}</p>
    @endforelse

    <p class="notice">{{ __('calendar.print.printed', ['name' => $printedBy, 'date' => now($tz)->format('d.m.Y H:i')]) }}<br>{{ __('calendar.print.notice') }}</p>
</x-pdf-layout>
