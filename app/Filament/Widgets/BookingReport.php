<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Bookings\BookingResource;
use App\Modules\Booking\Services\ActivityReport;
use App\Support\LocalTime;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Programările reale: săptămâna aceasta, luna aceasta și de la deschidere, cu evoluția pe ultimele săptămâni. */
class BookingReport extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Programări';

    protected ?string $pollingInterval = '120s';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('bookings.view');
    }

    protected function getStats(): array
    {
        $report = app(ActivityReport::class);
        [$weekStart, $weekEnd] = $report->week();
        [$lastStart, $lastEnd] = $report->week(1);
        [$monthStart, $monthEnd] = $report->month();

        $week = $report->between($weekStart, $weekEnd);
        $lastWeek = $report->between($lastStart, $lastEnd);
        $month = $report->between($monthStart, $monthEnd);
        $total = $report->total();
        $trend = $report->weeks(12);
        $diff = $week['bookings'] - $lastWeek['bookings'];

        return [
            Stat::make('Săptămâna aceasta', (string) $week['bookings'])
                ->description($week['participants'].' participanți · '.($diff === 0 ? 'la fel ca săptămâna trecută' : ($diff > 0 ? '+'.$diff : (string) $diff).' față de săptămâna trecută'))
                ->descriptionIcon($diff >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->descriptionColor($diff >= 0 ? 'success' : 'warning')
                ->chart($report->perDay())->chartColor('primary')
                ->url(BookingResource::getUrl('index')),
            Stat::make('În '.LocalTime::now()->translatedFormat('F'), (string) $month['bookings'])
                ->description($month['participants'].' participanți în luna aceasta')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->chart(array_column($trend, 'bookings'))->chartColor('info'),
            Stat::make('Total programări', (string) $total['bookings'])
                ->description($total['participants'].' participanți'.($total['first'] ? ' de la '.$total['first']->translatedFormat('j F Y') : ''))
                ->descriptionIcon('heroicon-m-trophy')
                ->chart(array_column($trend, 'participants'))->chartColor('success'),
            Stat::make('Urmează', (string) $total['upcoming'])
                ->description($total['completed'].' finalizate · '.$total['cancelled'].' anulate sau expirate · '.$total['requests'].' cereri deschise')
                ->descriptionIcon('heroicon-m-clock')->descriptionColor('gray'),
        ];
    }

    protected function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 4];
    }
}
