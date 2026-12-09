<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Audit\AuditLogger;
use App\Modules\Booking\Models\Booking;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\PaymentAllocation;
use App\Modules\Finance\Services\Payments\PaymentService;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Încasarea unei facturi emise (transfer bancar, numerar, card la POS): plata se înregistrează cu data reală a încasării
 * și se alocă facturii. Dacă factura e pentru o rezervare cu rest de plată, încasarea apare și pe rezervare.
 */
class InvoicePaymentService
{
    public const METHODS = ['bank_transfer' => 'Transfer bancar (OP)', 'cash' => 'Numerar', 'card_pos' => 'Card (POS)'];

    public function __construct(
        private readonly PaymentService $payments,
        private readonly AuditLogger $audit,
    ) {}

    public function collect(Invoice $invoice, string $method, int $amountMinor, string $date, ?string $reference, User $user): Payment
    {
        if ($invoice->status !== 'issued' || $invoice->document_type !== 'invoice') {
            throw new RuntimeException('Se pot încasa doar facturile emise.');
        }
        if (! array_key_exists($method, self::METHODS)) {
            throw new RuntimeException('Metoda de încasare nu este permisă.');
        }
        if ($amountMinor <= 0) {
            throw new RuntimeException('Suma trebuie să fie pozitivă.');
        }
        if ($amountMinor > $invoice->balanceMinor()) {
            throw new RuntimeException('Suma depășește restul de încasat ('.money($invoice->balanceMinor()).').');
        }
        $paidAt = LocalTime::fromLocal($date, '12:00') ?? throw new RuntimeException('Data încasării nu este validă.');
        if ($date > LocalTime::now()->toDateString()) {
            throw new RuntimeException('Data încasării nu poate fi în viitor.');
        }
        $note = trim('Factura '.$invoice->full_number.($reference ? ' · '.$reference : ''));

        $booking = $invoice->booking_id ? Booking::query()->find($invoice->booking_id) : null;
        $throughBooking = $booking && ! in_array($booking->status, ['cancelled', 'expired'], true) && ($booking->balanceMinor() ?? 0) >= $amountMinor;
        $payment = $throughBooking ? $this->payments->recordManual($booking, $method, $amountMinor, $user, $note) : null;

        return DB::transaction(function () use ($invoice, $method, $amountMinor, $paidAt, $note, $user, $payment, $reference) {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($amountMinor > $locked->balanceMinor()) {
                throw new RuntimeException('Factura a fost între timp încasată ('.money($locked->paid_minor).').');
            }
            if ($payment) {
                $payment->forceFill(['succeeded_at' => $paidAt])->save();
            } else {
                $payment = Payment::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'customer_id' => $locked->customer_id,
                    'method' => $method,
                    'purpose' => 'other',
                    'amount_minor' => $amountMinor,
                    'currency' => $locked->currency,
                    'status' => 'succeeded',
                    'succeeded_at' => $paidAt,
                    'recorded_by' => $user->id,
                    'note' => mb_substr($note, 0, 255),
                ]);
            }
            PaymentAllocation::query()->create(['payment_id' => $payment->id, 'invoice_id' => $locked->id, 'amount_minor' => $amountMinor]);
            $locked->forceFill(['paid_minor' => $locked->paid_minor + $amountMinor])->save();
            $this->audit->log('invoice.payment_recorded', $locked, ['payment_id' => $payment->id, 'method' => $method, 'amount_minor' => $amountMinor, 'reference' => $reference]);

            return $payment;
        });
    }
}
