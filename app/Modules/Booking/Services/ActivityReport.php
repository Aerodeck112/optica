<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\Booking;
use App\Modules\Finance\Models\Payment;
use App\Modules\Loyalty\Models\Voucher;
use App\Modules\Loyalty\Models\VoucherOrder;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cifrele reale pentru prima pagină a panoului: programări pe săptămână / lună / total, vouchere și încasări.
 * Programările se numără după ziua jocului (ora României); cererile neconfirmate, anulările și expirările se raportează separat.
 */
class ActivityReport
{
    /** Programările care au loc sau au avut loc (nu cereri, anulări sau expirări). */
    public const COUNTED = ['pending', 'confirmed', 'checked_in', 'completed', 'no_show'];

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} începutul și sfârșitul (exclusiv) săptămânii locale, de luni */
    public function week(int $weeksAgo = 0): array
    {
        $monday = LocalTime::now()->startOfWeek(CarbonImmutable::MONDAY)->subWeeks($weeksAgo)->toDateString();
        $start = LocalTime::fromLocal($monday, '00:00');

        return [$start, LocalTime::fromLocal(CarbonImmutable::parse($monday)->addWeek()->toDateString(), '00:00')];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function month(): array
    {
        $first = LocalTime::now()->startOfMonth();

        return [LocalTime::fromLocal($first->toDateString(), '00:00'), LocalTime::fromLocal($first->addMonth()->toDateString(), '00:00')];
    }

    private function played(): Builder
    {
        return Booking::query()->whereIn('status', self::COUNTED);
    }

    /** @return array{bookings: int, participants: int} */
    public function between(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $query = $this->played()->where('starts_at', '>=', $from)->where('starts_at', '<', $until);

        return ['bookings' => (clone $query)->count(), 'participants' => (int) (clone $query)->sum('participants')];
    }

    /** @return array{bookings: int, participants: int, completed: int, upcoming: int, cancelled: int, requests: int, first: ?CarbonImmutable} */
    public function total(): array
    {
        $first = $this->played()->min('starts_at');

        return [
            'bookings' => $this->played()->count(),
            'participants' => (int) $this->played()->sum('participants'),
            'completed' => Booking::query()->where('status', 'completed')->count(),
            'upcoming' => Booking::query()->whereIn('status', ['pending', 'confirmed'])->where('starts_at', '>=', now())->count(),
            'cancelled' => Booking::query()->whereIn('status', ['cancelled', 'expired'])->count(),
            'requests' => Booking::query()->where('status', 'request')->count(),
            'first' => $first ? LocalTime::toLocal(CarbonImmutable::parse($first)) : null,
        ];
    }

    /** Rezervări (inclusiv cereri) primite în intervalul dat, după momentul în care au fost făcute. */
    public function received(CarbonImmutable $from, CarbonImmutable $until): int
    {
        return Booking::query()->where('created_at', '>=', $from)->where('created_at', '<', $until)->count();
    }

    /**
     * Programările pe zile (luni … duminică) pentru o săptămână.
     *
     * @return list<int>
     */
    public function perDay(int $weeksAgo = 0): array
    {
        [$from, $until] = $this->week($weeksAgo);
        $days = array_fill(0, 7, 0);
        foreach ($this->played()->where('starts_at', '>=', $from)->where('starts_at', '<', $until)->pluck('starts_at') as $startsAt) {
            $days[LocalTime::toLocal(CarbonImmutable::parse($startsAt))->dayOfWeekIso - 1]++;
        }

        return $days;
    }

    /**
     * Programări pe ultimele săptămâni, cea mai veche prima.
     *
     * @return list<array{label: string, bookings: int, participants: int}>
     */
    public function weeks(int $count = 12): array
    {
        $out = [];
        for ($i = $count - 1; $i >= 0; $i--) {
            [$from, $until] = $this->week($i);
            $out[] = ['label' => LocalTime::toLocal($from)->format('d.m')] + $this->between($from, $until);
        }

        return $out;
    }

    /** @return array{sold: int, sold_month: int, online_value_minor: int, active: int, redeemed: int, expiring: int} */
    public function vouchers(): array
    {
        [$monthStart] = $this->month();
        $sold = Voucher::query()->where('origin', 'sale')->where('status', '!=', 'cancelled');

        return [
            'sold' => (clone $sold)->count(),
            'sold_month' => (clone $sold)->where('created_at', '>=', $monthStart)->count(),
            'online_value_minor' => (int) VoucherOrder::query()->whereNotNull('voucher_id')->sum('amount_minor'),
            'active' => Voucher::query()->where('status', 'active')->count(),
            'redeemed' => Voucher::query()->where('status', 'redeemed')->count(),
            'expiring' => Voucher::query()->where('status', 'active')->whereNotNull('valid_until')->whereBetween('valid_until', [LocalTime::now()->toDateString(), LocalTime::now()->addDays(30)->toDateString()])->count(),
        ];
    }

    /** Încasările reale (plăți reușite) într-un interval, după momentul încasării. */
    public function collected(CarbonImmutable $from, CarbonImmutable $until): int
    {
        return (int) Payment::query()->where('status', 'succeeded')->where('succeeded_at', '>=', $from)->where('succeeded_at', '<', $until)->sum('amount_minor');
    }
}
