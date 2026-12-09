<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\VoucherOrders\VoucherOrderResource;
use App\Filament\Resources\Vouchers\VoucherResource;
use App\Modules\Booking\Services\ActivityReport;
use App\Support\LocalTime;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Voucherele cadou și încasările. */
class VoucherReport extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Vouchere și încasări';

    protected ?string $pollingInterval = '120s';

    public static function canView(): bool
    {
        return (bool) (auth()->user()?->can('vouchers.manage') || auth()->user()?->can('finance.view'));
    }

    protected function getStats(): array
    {
        $report = app(ActivityReport::class);
        $vouchers = $report->vouchers();
        $user = auth()->user();
        $stats = [];

        if ($user?->can('vouchers.manage')) {
            $stats[] = Stat::make('Vouchere vândute', (string) $vouchers['sold'])
                ->description($vouchers['sold_month'].' în luna aceasta'.($vouchers['online_value_minor'] ? ' · '.Money::format($vouchers['online_value_minor']).' online, în total' : ''))
                ->descriptionIcon('heroicon-m-gift')->color('primary')
                ->url(VoucherOrderResource::getUrl('index'));
            $stats[] = Stat::make('Vouchere de folosit', (string) $vouchers['active'])
                ->description($vouchers['redeemed'].' folosite deja'.($vouchers['expiring'] ? ' · '.$vouchers['expiring'].' expiră în 30 de zile' : ''))
                ->descriptionIcon($vouchers['expiring'] ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-ticket')
                ->descriptionColor($vouchers['expiring'] ? 'warning' : 'gray')
                ->url(VoucherResource::getUrl('index'));
        }
        if ($user?->can('finance.view')) {
            [$weekStart, $weekEnd] = $report->week();
            [$monthStart, $monthEnd] = $report->month();
            $daily = [];
            for ($i = 13; $i >= 0; $i--) {
                $day = LocalTime::fromLocal(LocalTime::now()->subDays($i)->toDateString(), '00:00');
                $daily[] = round($report->collected($day, $day->addDay()) / 100);
            }
            $stats[] = Stat::make('Încasat săptămâna aceasta', Money::format($report->collected($weekStart, $weekEnd)))
                ->description('Plăți online, card, numerar și transfer')->descriptionIcon('heroicon-m-banknotes')
                ->chart($daily)->chartColor('success');
            $stats[] = Stat::make('Încasat în '.LocalTime::now()->translatedFormat('F'), Money::format($report->collected($monthStart, $monthEnd)))
                ->description('Din '.LocalTime::now()->startOfMonth()->translatedFormat('j F'))->descriptionIcon('heroicon-m-chart-bar');
        }

        return $stats;
    }

    protected function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 4];
    }
}
