<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Providers\Fakes\FakePaymentGateway;
use App\Core\Settings\Settings;
use App\Modules\Payment\Actions\SettlePayment;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Jobs\ProcessGatewayWebhook;
use App\Modules\Payment\Models\GatewayWebhookEvent;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Mail\InvoiceMail;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Support\InvoiceRenderer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PosFixture;

function staffKey(): array
{
    return ['Idempotency-Key' => (string) Str::uuid()];
}

function webhook(object $test, array $body, ?string $signature = null)
{
    $payload = json_encode($body);

    return $test->call('POST', '/api/v1/webhooks/payments/fake', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_FAKE_SIGNATURE' => $signature ?? FakePaymentGateway::sign($payload),
    ], $payload);
}

it('runs a checkout through the staff API and replays a retried completion with the same key', function () {
    $f = PosFixture::make($this);
    $h = $this->staffHeaders($f->owner(), $f->b->salon);

    $id = $this->postJson('/api/v1/staff/pos/orders', [], $h + staffKey())->assertCreated()->json('data.id');
    $this->postJson("/api/v1/staff/pos/orders/{$id}/items", ['type' => 'service', 'ref' => $f->b->haircut->public_id, 'barber' => $f->b->barberA->public_id], $h)->assertOk()
        ->assertJsonPath('data.totals.total.amount', 6000);
    $this->postJson("/api/v1/staff/pos/orders/{$id}/items", ['type' => 'tip', 'amount' => 1000, 'barber' => $f->b->barberA->public_id], $h)->assertOk()
        ->assertJsonPath('data.totals.total.amount', 7000)->assertJsonPath('data.totals.tip.amount', 1000);
    $this->postJson("/api/v1/staff/pos/orders/{$id}/items", ['type' => 'service', 'ref' => $f->b->haircut->public_id, 'unit_price' => 1], $h)->assertOk()
        ->assertJsonPath('data.totals.total.amount', 13000); // a client price is ignored

    $body = ['payments' => [['method' => 'card', 'amount' => 13000]]];
    $this->postJson("/api/v1/staff/pos/orders/{$id}/complete", $body, $h)->assertStatus(428);
    $key = staffKey();
    $first = $this->postJson("/api/v1/staff/pos/orders/{$id}/complete", $body, $h + $key)->assertOk()->assertJsonPath('data.status', 'completed');
    $retry = $this->postJson("/api/v1/staff/pos/orders/{$id}/complete", $body, $h + $key)->assertOk();

    expect($retry->json('data.invoices.0.number'))->toBe($first->json('data.invoices.0.number'))
        ->and($f->run(fn () => Payment::query()->count()))->toBe(1)
        ->and($f->run(fn () => Invoice::query()->count()))->toBe(1);
    $this->postJson("/api/v1/staff/pos/orders/{$id}/complete", $body, $h + staffKey())->assertStatus(409)->assertJsonPath('code', 'POS_ORDER_NOT_DRAFT');
});

describe('online payments', function () {
    it('completes a draft from a signed webhook once, and ignores the replay', function () {
        $f = PosFixture::make($this);
        $f->run(fn () => PaymentMethod::query()->where('code', 'online')->update(['is_active' => true]));
        $order = $f->haircutOrder();
        $this->actingAs($f->owner());

        $link = $this->postJson($this->salonUrl($f->b->salon, "/pos/orders/{$order->public_id}/payment-link"))->assertCreated();
        expect($link->json('data.url'))->toContain('reference=fake_');
        $payment = $f->run(fn () => Payment::query()->sole());
        expect($payment->status)->toBe(PaymentStatus::Pending);

        $event = ['id' => 'evt_1', 'type' => 'charge', 'reference' => $payment->provider_ref, 'status' => 'succeeded', 'amount' => 6000, 'currency' => 'QAR'];
        webhook($this, $event)->assertOk()->assertJsonPath('received', true);
        webhook($this, $event)->assertOk()->assertJsonPath('duplicate', true);

        $order = $f->run(fn () => $order->fresh());
        expect($order->status)->toBe(OrderStatus::Completed)
            ->and($order->paid_amount)->toBe(6000)
            ->and($f->run(fn () => Payment::query()->count()))->toBe(1)
            ->and($f->run(fn () => Invoice::query()->count()))->toBe(1)
            ->and(GatewayWebhookEvent::query()->where('signature_valid', true)->count())->toBe(1)
            ->and(GatewayWebhookEvent::query()->sole()->processed_at)->not->toBeNull();

        // Re-running the job for the same event does nothing more.
        (new ProcessGatewayWebhook(GatewayWebhookEvent::query()->sole()->id))->handle(app(SettlePayment::class));
        expect($f->run(fn () => Invoice::query()->count()))->toBe(1);
    });

    it('rejects bad signatures, wrong amounts and unknown references without settling anything', function () {
        $f = PosFixture::make($this);
        $f->run(fn () => PaymentMethod::query()->where('code', 'online')->update(['is_active' => true]));
        $order = $f->haircutOrder();
        $this->actingAs($f->owner())->postJson($this->salonUrl($f->b->salon, "/pos/orders/{$order->public_id}/payment-link"))->assertCreated();
        $payment = $f->run(fn () => Payment::query()->sole());

        webhook($this, ['id' => 'evt_x', 'reference' => $payment->provider_ref, 'status' => 'succeeded'], 'forged')->assertStatus(401);
        webhook($this, ['id' => 'evt_2', 'reference' => $payment->provider_ref, 'status' => 'succeeded', 'amount' => 1, 'currency' => 'QAR'])->assertOk();
        webhook($this, ['id' => 'evt_3', 'reference' => 'fake_unknown', 'status' => 'succeeded'])->assertOk();

        expect($f->run(fn () => $payment->fresh()->status))->toBe(PaymentStatus::Pending)
            ->and($f->run(fn () => $order->fresh()->status))->toBe(OrderStatus::Draft)
            ->and(GatewayWebhookEvent::query()->where('signature_valid', false)->count())->toBe(1)
            ->and(GatewayWebhookEvent::query()->where('event_id', 'evt_2')->value('error'))->toBe('amount or currency mismatch')
            ->and(GatewayWebhookEvent::query()->where('event_id', 'evt_3')->value('error'))->toBe('unknown reference');

        // The forged delivery never blocks the real event id.
        webhook($this, ['id' => 'evt_x', 'reference' => $payment->provider_ref, 'status' => 'succeeded', 'amount' => 6000, 'currency' => 'QAR'])->assertOk()->assertJsonPath('received', true);
        expect($f->run(fn () => $order->fresh()->status))->toBe(OrderStatus::Completed);
    });

    it('sends an online refund to the provider in a queued job', function () {
        $f = PosFixture::make($this);
        $f->run(fn () => PaymentMethod::query()->where('code', 'online')->update(['is_active' => true]));
        $order = $f->haircutOrder();
        $this->actingAs($f->owner())->postJson($this->salonUrl($f->b->salon, "/pos/orders/{$order->public_id}/payment-link"))->assertCreated();
        $payment = $f->run(fn () => Payment::query()->sole());
        webhook($this, ['id' => 'evt_ok', 'reference' => $payment->provider_ref, 'status' => 'succeeded', 'amount' => 6000, 'currency' => 'QAR'])->assertOk();
        $item = $f->run(fn () => $order->items()->sole());

        $this->postJson($this->salonUrl($f->b->salon, "/pos/orders/{$order->public_id}/refunds"), ['items' => [['item' => $item->id, 'quantity' => 1]], 'method' => 'online', 'reason' => 'unhappy'], staffKey())
            ->assertOk()->assertJsonPath('data.status', 'refunded');
        $refund = $f->run(fn () => Payment::query()->where('kind', 'refund')->sole());
        expect($refund->status)->toBe(PaymentStatus::Succeeded) // sync queue in tests: the job ran
            ->and($refund->amount)->toBe(-6000)
            ->and($refund->provider_ref)->toStartWith('fake_refund_');
    });
});

describe('permissions and isolation', function () {
    it('keeps barbers out unless the salon turns on barber checkout', function () {
        $f = PosFixture::make($this);
        $barberUser = $f->b->barberA->user;
        $h = $this->staffHeaders($barberUser, $f->b->salon);
        $this->postJson('/api/v1/staff/pos/orders', [], $h + staffKey())->assertForbidden();

        $f->run(fn () => Settings::set($f->b->salon, 'pos.barber_checkout', true));
        app('auth')->forgetGuards();
        $this->postJson('/api/v1/staff/pos/orders', [], $h + staffKey())->assertCreated();
    });

    it('lets only refund-holders refund, and hides another salon’s sales', function () {
        $f = PosFixture::make($this);
        $order = $f->haircutOrder();
        $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'card', 'amount' => 6000]]));
        $item = $f->run(fn () => $order->items()->sole());
        $reception = $this->memberOf($f->b->salon, P::RECEPTIONIST, [$f->b->branch]);
        $accountant = $this->memberOf($f->b->salon, P::ACCOUNTANT, [$f->b->branch]);
        $body = ['items' => [['item' => $item->id, 'quantity' => 1]], 'method' => 'card', 'reason' => 'x'];

        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/refunds", $body, $this->staffHeaders($reception, $f->b->salon) + staffKey())->assertForbidden();
        app('auth')->forgetGuards();
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/refunds", $body, $this->staffHeaders($accountant, $f->b->salon) + staffKey())->assertOk()->assertJsonPath('data.status', 'refunded');

        app('auth')->forgetGuards();
        $other = PosFixture::make($this, 'salon-b');
        $hb = $this->staffHeaders($other->owner(), $other->b->salon);
        $this->getJson("/api/v1/staff/pos/orders/{$order->public_id}", $hb)->assertNotFound();
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/refunds", $body, $hb + staffKey())->assertNotFound();
        $invoice = $f->run(fn () => Invoice::query()->where('kind', 'invoice')->sole());
        app('auth')->shouldUse('web');
        $this->actingAs($other->owner())->get($this->salonUrl($other->b->salon, "/invoices/{$invoice->public_id}/pdf"))->assertNotFound();
    });

    it('refuses an over-threshold discount from a receptionist over HTTP', function () {
        $f = PosFixture::make($this);
        $order = $f->haircutOrder();
        $reception = $this->memberOf($f->b->salon, P::RECEPTIONIST, [$f->b->branch]);
        $h = $this->staffHeaders($reception, $f->b->salon);
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/discounts", ['calc' => 'percent', 'value' => 5000, 'reason' => 'friend'], $h)
            ->assertForbidden()->assertJsonPath('code', 'DISCOUNT_APPROVAL_REQUIRED');
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/discounts", ['calc' => 'percent', 'value' => 1000, 'reason' => 'regular'], $h)
            ->assertOk()->assertJsonPath('data.totals.discount.amount', 600);
    });
});

describe('invoices', function () {
    it('renders A4 PDF and 80 mm receipt, sends by email and WhatsApp link', function () {
        Mail::fake();
        $f = PosFixture::make($this, taxBp: 500);
        $order = $f->order([[ItemType::Service, $f->b->haircut->public_id]]);
        $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'card', 'amount' => 6000]]));
        $invoice = $f->run(fn () => Invoice::query()->sole());
        $this->actingAs($f->owner());

        $pdf = $this->get($this->salonUrl($f->b->salon, "/invoices/{$invoice->public_id}/pdf"))->assertOk();
        expect($pdf->headers->get('Content-Type'))->toBe('application/pdf')->and(substr((string) $pdf->getContent(), 0, 5))->toBe('%PDF-');
        $this->get($this->salonUrl($f->b->salon, "/invoices/{$invoice->public_id}/receipt"))->assertOk()
            ->assertSee($invoice->number)->assertSee('فاتورة')->assertSee('VAT')->assertSee($invoice->money(286)->format('en'));

        $this->postJson($this->salonUrl($f->b->salon, "/invoices/{$invoice->public_id}/send"), ['channel' => 'email', 'to' => 'ali@example.com'])->assertOk();
        Mail::assertQueued(InvoiceMail::class, fn (InvoiceMail $m) => $m->hasTo('ali@example.com') && str_contains($m->url, 'signature='));
        $wa = $this->postJson($this->salonUrl($f->b->salon, "/invoices/{$invoice->public_id}/send"), ['channel' => 'whatsapp'])->assertOk();
        expect($wa->json('data.whatsapp_url'))->toStartWith('https://wa.me/97455000001?text=');
    });

    it('serves a signed public link, refuses a tampered one, and lists the customer’s own invoices', function () {
        $f = PosFixture::make($this);
        $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
        $f->run(fn () => $f->b->customer->forceFill(['customer_account_id' => $account->id])->save());
        $order = $f->haircutOrder();
        $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'card', 'amount' => 6000]]));
        $invoice = $f->run(fn () => Invoice::query()->sole());

        $url = $f->run(fn () => InvoiceRenderer::publicUrl($invoice));
        $this->get($url)->assertOk()->assertSee($invoice->number);
        $this->get(str_replace($invoice->public_id, strrev($invoice->public_id), $url))->assertForbidden();
        $this->get(preg_replace('/signature=[^&]+/', 'signature=abc', $url))->assertForbidden();

        $h = $this->customerHeaders($account);
        $this->getJson('/api/v1/customer/invoices', $h)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.number', $invoice->number);
        $show = $this->getJson("/api/v1/customer/invoices/{$invoice->public_id}", $h)->assertOk();
        $this->get($show->json('data.pdf_url'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        app('auth')->forgetGuards();
        $this->getJson("/api/v1/customer/invoices/{$invoice->public_id}", $this->customerHeaders(CustomerAccount::query()->create(['phone' => '+97455999999', 'locale' => 'en'])))->assertNotFound();
    });
});

it('renders the POS, invoices, cash shift, sales report and POS settings pages', function () {
    $f = PosFixture::make($this);
    $f->openShift(5000);
    $order = $f->haircutOrder();
    $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 6000, 'tendered' => 10000]]));
    $this->actingAs($f->owner());

    $this->get($this->salonUrl($f->b->salon, '/pos'))->assertInertia(fn (Assert $p) => $p->component('Pos/Index')
        ->has('catalog.services', 2)->has('catalog.products', 1)->where('shift', fn ($s) => $s !== null)->has('methods'));
    $this->get($this->salonUrl($f->b->salon, '/invoices'))->assertInertia(fn (Assert $p) => $p->component('Invoices/Index')->has('invoices', 1));
    $this->get($this->salonUrl($f->b->salon, '/cash-shifts'))->assertInertia(fn (Assert $p) => $p->component('CashShifts/Index')
        ->where('open.report.expected.amount', 11000)->where('open.report.cash_sales.amount', 6000));
    $this->get($this->salonUrl($f->b->salon, '/reports/sales'))->assertInertia(fn (Assert $p) => $p->component('Reports/Sales')
        ->where('report.summary.sales.amount', 6000)->where('report.by_method.0.method.code', 'cash')->where('report.by_barber.0.services.amount', 6000));
    $this->get($this->salonUrl($f->b->salon, '/settings/pos'))->assertInertia(fn (Assert $p) => $p->component('Settings/Pos')->has('methods', 5));
    $this->put($this->salonUrl($f->b->salon, '/settings/pos'), ['methods' => ['wallet' => true], 'discount_threshold' => 15, 'barber_checkout' => true])->assertSessionHasNoErrors();
    expect($f->run(fn () => PaymentMethod::query()->where('code', 'wallet')->value('is_active')))->toBeTrue()
        ->and($f->run(fn () => Settings::get($f->b->salon, 'pos.discount_threshold_bp')))->toBe(1500);

    $shift = $f->run(fn () => CashShift::query()->sole());
    $this->put($this->salonUrl($f->b->salon, "/cash-shifts/{$shift->public_id}/close"), ['counted_cash' => 11000])->assertSessionHasNoErrors();
    expect($f->run(fn () => $shift->fresh()))->status->toBe('closed')->variance->toBe(0);
});
