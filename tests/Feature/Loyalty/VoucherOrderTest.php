<?php

namespace Tests\Feature\Loyalty;

use App\Filament\Resources\VoucherOrders\Pages\ListVoucherOrders;
use App\Models\User;
use App\Modules\Catalog\Models\Package;
use App\Modules\Core\Models\Integration;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Services\Payments\PaymentService;
use App\Modules\Loyalty\Models\Voucher;
use App\Modules\Loyalty\Models\VoucherOrder;
use App\Modules\Notifications\Models\MessageLog;
use Database\Seeders\BaseDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class VoucherOrderTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsec_test_fictiv';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BaseDataSeeder::class);
        foreach (['sesiune-vr' => ['per_person', 11000], 'arena-privata' => ['flat', 88000]] as $slug => [$model, $price]) {
            Package::query()->create(['slug' => ['ro' => $slug], 'name' => ['ro' => $slug], 'type' => 'session', 'pricing_model' => $model,
                'price_minor' => $price, 'max_participants' => 8, 'slot_minutes' => 60, 'is_active' => true, 'published_locales' => ['ro']]);
        }
    }

    private function enableStripe(): void
    {
        $integration = Integration::query()->firstOrNew(['key' => 'payments']);
        $integration->forceFill(['driver' => 'stripe', 'mode' => 'sandbox', 'status' => 'sandbox_tested']);
        $integration->storeCredentials(['secret_key' => 'sk_test_fictiv', 'webhook_secret' => self::WEBHOOK_SECRET]);
        $integration->save();
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_v1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_v1'])]);
    }

    private function order(string $product = 'doi')
    {
        return $this->post(route('forms.voucher'), [
            'product' => $product, 'buyer_name' => 'Ana Exemplu', 'buyer_email' => 'ana@example.test',
            'recipient_name' => 'Andrei', 'message' => 'La mulți ani!', 'accept_terms' => '1', '_started' => time() - 30,
        ]);
    }

    private function paidWebhook(Payment $payment, string $eventId = 'evt_v1')
    {
        $payload = json_encode(['id' => $eventId, 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => $payment->provider_reference, 'client_reference_id' => $payment->uuid, 'payment_status' => 'paid',
            'amount_total' => $payment->amount_minor, 'currency' => 'ron', 'payment_intent' => 'pi_test_v1',
        ]]]);
        $timestamp = time();

        return $this->call('POST', route('webhooks.handle', ['provider' => 'stripe']), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1=".hash_hmac('sha256', $timestamp.'.'.$payload, self::WEBHOOK_SECRET),
        ], $payload);
    }

    public function test_paid_order_issues_one_voucher_and_emails_the_buyer(): void
    {
        $this->enableStripe();
        $this->get(lroute('voucher.order.create').'?tip=doi')->assertOk()->assertSee('Voucher pentru doi — 220 lei', false);

        $this->order()->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_v1');
        $order = VoucherOrder::query()->sole();
        $this->assertSame(22000, (int) $order->amount_minor);
        $this->assertSame('voucher_sale', $order->payment->purpose);
        $this->assertNull($order->payment->booking_id);

        $this->paidWebhook($order->payment)->assertOk();
        $this->paidWebhook($order->payment, 'evt_v1_retrimis')->assertOk();

        $voucher = Voucher::query()->sole();
        $this->assertSame('package', $voucher->type);
        $this->assertSame(2, (int) $voucher->package_participants);
        $this->assertSame('Andrei', $voucher->recipient_name);
        $this->assertSame(now()->addMonthsNoOverflow(6)->toDateString(), $voucher->valid_until->toDateString());
        $this->assertSame('issued', $order->fresh()->status);
        $this->assertSame(1, MessageLog::query()->where('template_key', 'voucher.purchased')->where('recipient_hash', hash('sha256', 'email|ana@example.test'))->count());

        $this->get(lroute('voucher.order.show', ['order' => $order->uuid]))->assertForbidden();
        $this->get(URL::signedRoute('ro.voucher.order.show', ['order' => $order->uuid]))->assertOk()->assertSee($voucher->code);
        $this->get(URL::signedRoute('ro.voucher.order.download', ['order' => $order->uuid]))->assertOk()->assertSee($voucher->code);
    }

    public function test_without_online_payments_the_order_page_points_to_contact(): void
    {
        $this->get(lroute('voucher.order.create'))->assertOk()->assertSee('Plata online pentru vouchere va fi disponibilă în curând');
        $this->order()->assertSessionHasErrors('product');
        $this->assertSame(0, VoucherOrder::query()->count());
    }

    private function staff(string $role): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user;
    }

    private array $stripeSession = [];

    private function stripeSays(string $paymentStatus, string $status = 'complete'): void
    {
        if ($this->stripeSession === []) {
            Http::fake(['api.stripe.com/v1/checkout/sessions/*' => fn () => Http::response($this->stripeSession)]);
        }
        $this->stripeSession = ['id' => 'cs_test_v1', 'payment_status' => $paymentStatus, 'status' => $status,
            'amount_total' => 22000, 'currency' => 'ron', 'payment_intent' => 'pi_test_v1'];
    }

    public function test_without_the_stripe_webhook_the_voucher_is_issued_when_the_buyer_returns_and_the_team_is_alerted_in_the_panel(): void
    {
        $this->enableStripe();
        $manager = $this->staff('manager');
        $this->order();
        $order = VoucherOrder::query()->sole();
        $this->stripeSays('paid');

        $this->get(URL::signedRoute('ro.voucher.order.show', ['order' => $order->uuid, 'paid' => 1]))->assertOk();

        $voucher = Voucher::query()->sole();
        $this->assertSame($voucher->id, $order->fresh()->voucher_id);
        $this->assertSame('succeeded', $order->payment->fresh()->status);
        $alerts = $manager->notifications()->get()->pluck('data.title');
        $this->assertContains('Voucher vândut online: '.$voucher->code, $alerts);
        $this->assertContains('Plată confirmată prin verificare directă la Stripe', $alerts);
    }

    public function test_the_scheduled_check_issues_vouchers_for_paid_orders_and_leaves_unpaid_ones(): void
    {
        $this->enableStripe();
        $this->order();
        $this->travel(5)->minutes();
        $this->stripeSays('unpaid', 'open');

        $this->assertSame(0, app(PaymentService::class)->reconcilePending());
        $this->assertSame(0, Voucher::query()->count());

        $this->stripeSays('paid');
        $this->assertSame(1, app(PaymentService::class)->reconcilePending());
        $this->assertSame(1, Voucher::query()->count());
    }

    public function test_the_panel_lists_online_orders_and_can_check_the_payment_or_issue_the_voucher_manually(): void
    {
        $this->enableStripe();
        $this->order();
        $this->order('vr');
        [$first, $second] = VoucherOrder::query()->orderBy('id')->get()->all();
        Filament::setCurrentPanel('admin');
        $page = Livewire::actingAs($this->staff('manager'))->test(ListVoucherOrders::class)
            ->assertCanSeeTableRecords([$first, $second])->assertSee('Așteaptă plata');

        $this->stripeSays('paid');
        $page->callAction(TestAction::make('check_payment')->table($first))->assertNotified();
        $this->assertNotNull($first->fresh()->voucher_id);

        $page->callAction(TestAction::make('issue_manually')->table($second), ['reason' => 'plată văzută în Stripe']);
        $this->assertNotNull($second->fresh()->voucher_id);
        $this->assertSame('succeeded', $second->payment->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.confirmed_manually']);
    }
}
