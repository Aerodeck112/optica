<?php

namespace App\Filament\Widgets;

use App\Modules\Booking\Services\ActivityReport;
use Filament\Widgets\ChartWidget;

/** Programările săptămânii pe zile, comparate cu săptămâna trecută. */
class WeekChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Săptămâna aceasta, pe zile';

    protected ?string $description = 'Programări după ziua jocului, comparate cu săptămâna trecută';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 1];

    protected ?string $pollingInterval = '120s';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('bookings.view');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $report = app(ActivityReport::class);

        return [
            'datasets' => [
                ['label' => 'Săptămâna aceasta', 'data' => $report->perDay(), 'backgroundColor' => '#e61c4a', 'borderRadius' => 6, 'maxBarThickness' => 34],
                ['label' => 'Săptămâna trecută', 'data' => $report->perDay(1), 'backgroundColor' => 'rgba(123, 77, 255, 0.35)', 'borderRadius' => 6, 'maxBarThickness' => 34],
            ],
            'labels' => ['Lun', 'Mar', 'Mie', 'Joi', 'Vin', 'Sâm', 'Dum'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]], 'x' => ['grid' => ['display' => false]]],
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }
}
