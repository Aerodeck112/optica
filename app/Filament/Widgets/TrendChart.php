<?php

namespace App\Filament\Widgets;

use App\Modules\Booking\Services\ActivityReport;
use Filament\Widgets\ChartWidget;

/** Evoluția pe ultimele 12 săptămâni: programări și participanți. */
class TrendChart extends ChartWidget
{
    protected static ?int $sort = 6;

    protected ?string $heading = 'Ultimele 12 săptămâni';

    protected ?string $description = 'Programări și participanți pe fiecare săptămână (data de luni)';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 2];

    protected ?string $pollingInterval = '120s';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('bookings.view');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $weeks = app(ActivityReport::class)->weeks(12);

        return [
            'datasets' => [
                ['label' => 'Programări', 'data' => array_column($weeks, 'bookings'), 'borderColor' => '#e61c4a', 'backgroundColor' => 'rgba(230, 28, 74, 0.12)', 'fill' => true, 'tension' => 0.35, 'yAxisID' => 'y'],
                ['label' => 'Participanți', 'data' => array_column($weeks, 'participants'), 'borderColor' => '#7b4dff', 'backgroundColor' => 'transparent', 'borderDash' => [6, 4], 'tension' => 0.35, 'yAxisID' => 'y1'],
            ],
            'labels' => array_column($weeks, 'label'),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'title' => ['display' => true, 'text' => 'Programări']],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'ticks' => ['precision' => 0], 'title' => ['display' => true, 'text' => 'Participanți']],
                'x' => ['grid' => ['display' => false]],
            ],
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }
}
