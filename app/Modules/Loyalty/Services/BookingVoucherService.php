<?php

namespace App\Modules\Loyalty\Services;

use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingException;
use App\Modules\Booking\Services\PricingService;
use App\Modules\Booking\Services\Quote;
use App\Modules\Catalog\Models\Package;
use App\Modules\Finance\Models\Payment;
use App\Modules\Loyalty\Models\Voucher;
use App\Modules\Loyalty\Models\VoucherTransaction;
use App\Support\LocalTime;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Voucherul cadou folosit la programarea online: se introduce în același câmp ca un cod de reducere.
 * Voucherul nu este o reducere, ci o plată deja făcută: pe rezervare apare ca încasare cu metoda „voucher”.
 * Un voucher de pachet acoperă sesiunea pentru numărul de persoane de pe voucher (fără opțiuni suplimentare),
 * la prețul din ziua sesiunii; un voucher valoric acoperă suma, până la soldul lui.
 */
class BookingVoucherService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly VoucherService $vouchers,
    ) {}

    public function find(?string $code): ?Voucher
    {
        $normalized = Voucher::normalizeCode((string) $code);

        return $normalized === '' ? null : Voucher::query()->with('package')->where('code', $normalized)->first();
    }

    /**
     * Cât acoperă voucherul din rezervare.
     *
     * @return array{voucher: Voucher, amount_minor: int, label: string}
     *
     * @throws BookingException
     */
    public function evaluate(Voucher $voucher, Package $package, ?CarbonImmutable $startsAt, int $participants, Quote $quote): array
    {
        $today = LocalTime::now();
        if (! $voucher->isUsableOn($today)) {
            throw new BookingException('promo_code', match ($voucher->status) {
                'redeemed' => __('site.voucher_code.redeemed'),
                'expired' => __('site.voucher_code.expired'),
                'cancelled' => __('site.voucher_code.cancelled'),
                default => __('site.voucher_code.not_yet'),
            });
        }
        if ($startsAt && ! $voucher->isUsableOn(LocalTime::toLocal($startsAt))) {
            throw new BookingException('promo_code', __('site.voucher_code.valid_until', ['date' => $voucher->valid_until?->format('d.m.Y')]));
        }
        if (! $quote->priced) {
            throw new BookingException('promo_code', __('site.voucher_code.not_priced'));
        }
        $due = (int) $quote->dueMinor();

        if ($voucher->type === 'package') {
            if ((int) $voucher->package_id !== (int) $package->id) {
                throw new BookingException('promo_code', __('site.voucher_code.other_package', ['package' => $voucher->package?->getTranslation('name', app()->getLocale()) ?? '']));
            }
            $covered = min($participants, max(1, (int) $voucher->package_participants));
            $sessionQuote = $this->pricing->quote($package, $startsAt, $covered);
            $amount = (int) collect($sessionQuote->items)->whereIn('type', ['package', 'extra_person'])->sum('total_minor');
            $label = __('site.voucher_code.line_package', ['code' => $voucher->code, 'count' => $covered]);
        } else {
            $amount = (int) $voucher->balance_minor;
            $label = __('site.voucher_code.line_value', ['code' => $voucher->code]);
        }

        $amount = min($amount, $due);
        if ($amount <= 0) {
            throw new BookingException('promo_code', __('site.voucher_code.nothing'));
        }

        return ['voucher' => $voucher, 'amount_minor' => $amount, 'label' => $label];
    }

    /** Folosește voucherul pe rezervare și înregistrează plata. Se apelează în tranzacția care creează rezervarea. */
    public function apply(Voucher $voucher, Booking $booking, int $amountMinor): Payment
    {
        $redeemAmount = $voucher->type === 'value' && ! $voucher->allows_partial_use ? (int) $voucher->balance_minor : $amountMinor;
        $transaction = $this->vouchers->redeem($voucher->code, $redeemAmount, "booking:{$booking->id}:voucher", $booking, null, LocalTime::now());

        return Payment::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'method' => 'voucher',
            'purpose' => 'booking',
            'amount_minor' => $amountMinor,
            'currency' => $booking->currency,
            'status' => 'succeeded',
            'succeeded_at' => now(),
            'idempotency_key' => 'booking:'.$booking->id.':voucher-tx:'.$transaction->id,
            'note' => 'Voucher '.$voucher->code.' · '.Money::format($amountMinor),
        ]);
    }

    /** La anularea rezervării, voucherul revine clientului și plata cu voucher se marchează rambursată. */
    public function release(Booking $booking, string $reason): int
    {
        $released = 0;
        $redemptions = VoucherTransaction::query()->where('booking_id', $booking->id)->where('type', 'redeem')->get();
        foreach ($redemptions as $redemption) {
            $this->vouchers->reverse($redemption, null, 'Rezervarea '.$booking->code.' anulată: '.$reason);
            $released++;
        }
        Payment::query()->where('booking_id', $booking->id)->where('method', 'voucher')->where('status', 'succeeded')
            ->each(fn (Payment $payment) => $payment->forceFill(['status' => 'refunded', 'refunded_minor' => $payment->amount_minor])->save());

        return $released;
    }
}
