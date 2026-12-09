<?php

namespace Tests\Feature\Finance;

use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Models\User;
use App\Modules\Booking\Services\ActivityReport;
use App\Modules\Crm\Models\Customer;
use App\Modules\Finance\Models\DocumentSeries;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\InvoicePaymentService;
use App\Modules\Finance\Services\InvoiceService;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\BookingFixtures;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use BookingFixtures, RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-09 10:00', 'Europe/Bucharest'));
        Storage::fake('local');
        $this->seed(BaseDataSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);
        foreach (['company.legal_name' => 'Firma Test SRL', 'company.tax_id' => 'RO12345674', 'company.vat_payer' => 'yes'] as $k => $v) {
            $this->setting($k, $v);
        }
        DocumentSeries::query()->create(['document_type' => 'invoice', 'prefix' => 'AWT', 'next_number' => 1, 'padding' => 5, 'is_default' => true, 'is_active' => true]);
        $this->manager = User::factory()->create(['is_active' => true]);
        $this->manager->assignRole('manager');
        Filament::setCurrentPanel('admin');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function invoice(): Invoice
    {
        $service = app(InvoiceService::class);
        $customer = Customer::factory()->create(['type' => 'company', 'company_name' => 'Client SRL', 'company_tax_id' => 'RO76543210']);

        return $service->issue($service->createDraft([['description' => 'Team building VR', 'quantity' => 12, 'unit_gross_minor' => 7000, 'vat_group' => 'standard']], $customer));
    }

    public function test_a_bank_transfer_is_recorded_on_the_invoice_with_the_date_from_the_bank_statement(): void
    {
        $invoice = $this->invoice();
        $page = Livewire::actingAs($this->manager)->test(ViewInvoice::class, ['record' => $invoice->getRouteKey()]);

        $page->callAction('collect', ['method' => 'bank_transfer', 'amount' => '500.00', 'date' => '2026-12-07', 'reference' => 'OP 123'])->assertHasNoActionErrors();
        $invoice->refresh();
        $this->assertSame(50000, (int) $invoice->paid_minor);
        $this->assertSame('Încasată parțial', $invoice->paymentState());
        $payment = Payment::query()->sole();
        $this->assertSame(['bank_transfer', 'succeeded', 'other'], [$payment->method, $payment->status, $payment->purpose]);
        $this->assertSame('2026-12-07', LocalTime::toLocal($payment->succeeded_at)->toDateString());
        $this->assertStringContainsString('OP 123', $payment->note);

        $page->callAction('collect', ['method' => 'bank_transfer', 'amount' => '340.00', 'date' => '2026-12-09']);
        $this->assertSame('Încasată', $invoice->refresh()->paymentState());
        $this->assertSame(84000, (int) $invoice->allocations()->sum('amount_minor'));
        Livewire::test(ViewInvoice::class, ['record' => $invoice->getRouteKey()])->assertActionHidden('collect');

        [$weekStart, $weekEnd] = app(ActivityReport::class)->week();
        $this->assertSame(84000, app(ActivityReport::class)->collected($weekStart, $weekEnd));
    }

    public function test_more_than_the_rest_or_a_future_date_is_refused(): void
    {
        $invoice = $this->invoice();
        $service = app(InvoicePaymentService::class);

        foreach ([[84001, '2026-12-09'], [1000, '2026-12-10']] as [$amount, $date]) {
            try {
                $service->collect($invoice, 'bank_transfer', $amount, $date, null, $this->manager);
                $this->fail('Încasarea trebuia refuzată.');
            } catch (RuntimeException) {
            }
        }
        $this->assertSame(0, (int) $invoice->refresh()->paid_minor);
        $this->assertSame(0, Payment::query()->count());
    }
}
