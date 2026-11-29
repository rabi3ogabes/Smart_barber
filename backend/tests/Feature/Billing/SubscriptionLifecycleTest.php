<?php

use App\Core\Contracts\PlanLimits;
use App\Core\Exceptions\AppException;
use App\Core\Features\Feature;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Providers\Fakes\FakePaymentGateway;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Actions\Invoicing;
use App\Modules\Billing\Actions\PlatformPayments;
use App\Modules\Billing\Actions\RunBilling;
use App\Modules\Billing\Actions\Subscriptions;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\BillingCredit;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Notification\Models\NotificationLog;
use Carbon\CarbonImmutable;
use Database\Seeders\BillingCatalogSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(BillingCatalogSeeder::class);
    $this->travelTo(now()->setDate(2026, 11, 1)->setTime(9, 0));
});

function plan(string $code): SubscriptionPlan
{
    return SubscriptionPlan::query()->where('code', $code)->firstOrFail();
}

function subs(): Subscriptions
{
    return app(Subscriptions::class);
}

it('runs a trial, converts it into the first invoice and computes features from the plan', function () {
    ['salon' => $salon] = $this->makeSalon();
    Feature::enable($salon, Feature::INVENTORY); // a hand-set flag from before billing
    $sub = subs()->startTrial($salon, plan('starter'), 1);

    expect($sub->status)->toBe('trialing')->and($sub->trial_ends_at->toDateString())->toBe('2026-11-15')
        ->and(Feature::enabled($salon, Feature::LOYALTY))->toBeTrue()
        ->and(Feature::enabled($salon, Feature::INVENTORY))->toBeFalse() // computed now: Starter has no inventory
        ->and(Feature::enabled($salon, Feature::AI_STUDIO))->toBeFalse()
        ->and(PlatformInvoice::query()->count())->toBe(0);

    // Three days before the end: one reminder (a second run sends nothing new).
    $this->travelTo(now()->setDate(2026, 11, 12));
    app(RunBilling::class)();
    app(RunBilling::class)();
    expect(NotificationLog::query()->withoutGlobalScopes()->where('event_key', 'billing.trial_ending')->where('channel', 'email')->count())->toBe(1);

    $this->travelTo(now()->setDate(2026, 11, 15)->setTime(10, 0));
    app(RunBilling::class)();
    $sub->refresh();
    $invoice = PlatformInvoice::query()->sole();
    expect($sub->status)->toBe('active')->and($sub->current_period_end->toDateString())->toBe('2026-12-15')
        ->and($invoice->number)->toBe('SB-2026-000001')->and($invoice->total_amount)->toBe(29900)->and($invoice->reason)->toBe('subscription')
        ->and($invoice->lines[0]['description']['en'])->toBe('Starter — 1 month(s)');
});

it('upgrades mid-period with a prorated invoice and downgrades into account credit', function () {
    ['salon' => $salon] = $this->makeSalon();
    $sub = subs()->subscribe($salon, plan('starter'), 1);
    expect(PlatformInvoice::query()->sole()->total_amount)->toBe(29900);

    // Day 15 of 30: + half of Professional, − half of Starter.
    $this->travelTo(now()->setDate(2026, 11, 16)->setTime(14, 0));
    $preview = subs()->previewChange($sub, plan('professional'), 1);
    expect($preview['net'])->toBe(15000)->and($preview['remaining_days'])->toBe(15)->and($preview['period_restarts'])->toBeFalse();
    $r = subs()->changePlan($sub, plan('professional'), 1);
    expect($r['invoice']->total_amount)->toBe(15000)->and($r['invoice']->reason)->toBe('change')
        ->and(array_column($r['invoice']->lines, 'amount'))->toBe([29950, -14950])
        ->and($r['subscription']->current_period_end->toDateString())->toBe('2026-12-01')
        ->and(Feature::enabled($salon, Feature::AI_STUDIO))->toBeTrue();

    // Day 25: back to Starter. 5 days left: credit 99.83, charge 49.83 → 50.00 of credit.
    $this->travelTo(now()->setDate(2026, 11, 26));
    $r = subs()->changePlan($r['subscription'], plan('starter'), 1);
    expect($r['invoice'])->toBeNull()->and($r['credit'])->toBe(5000)->and(BillingCredit::balance($salon->id))->toBe(5000)
        ->and(Feature::enabled($salon, Feature::AI_STUDIO))->toBeFalse();

    // The renewal uses the credit first.
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(10, 0));
    app(RunBilling::class)();
    $renewal = PlatformInvoice::query()->where('reason', 'renewal')->sole();
    expect($renewal->subtotal_amount)->toBe(29900)->and($renewal->credit_applied_amount)->toBe(5000)->and($renewal->total_amount)->toBe(24900)
        ->and(BillingCredit::balance($salon->id))->toBe(0);
});

it('restarts the period when the billing period changes, crediting what was unused', function () {
    ['salon' => $salon] = $this->makeSalon();
    $sub = subs()->subscribe($salon, plan('professional'), 1);
    $this->travelTo(now()->setDate(2026, 11, 11));
    $r = subs()->changePlan($sub, plan('professional'), 12);
    // 20 of 30 days unused of 599.00 = 399.33; the year costs 5,966.00.
    expect($r['invoice']->total_amount)->toBe(596600 - 39933)
        ->and($r['subscription']->current_period_start->toDateString())->toBe('2026-11-11')
        ->and($r['subscription']->current_period_end->toDateString())->toBe('2027-11-11');
});

it('refuses a downgrade the salon no longer fits in', function () {
    ['salon' => $salon] = $this->makeSalon();
    $sub = subs()->subscribe($salon, plan('professional'), 1);
    $this->addBranch($salon, 'Lusail');

    expect(fn () => subs()->changePlan($sub, plan('starter'), 1))->toThrow(AppException::class);
    try {
        subs()->changePlan($sub, plan('starter'), 1);
    } catch (AppException $e) {
        expect($e->errorCode->value)->toBe('BILLING_PLAN_LIMIT_EXCEEDED');
    }
});

it('adds and removes add-ons with prorated charges and credit, and tops up limits', function () {
    ['salon' => $salon] = $this->makeSalon();
    $sub = subs()->subscribe($salon, plan('starter'), 1);
    $limits = app(PlanLimits::class);
    expect($limits->allows($salon->id, PlanLimits::WHATSAPP))->toBeFalse(); // Starter: 0 messages

    $this->travelTo(now()->setDate(2026, 11, 21)); // 10 of 30 days left
    $r = subs()->addAddon($sub, Addon::query()->where('code', 'whatsapp')->firstOrFail());
    expect($r['invoice']->total_amount)->toBe(2633) // 79.00 × 10/30
        ->and(Feature::enabled($salon, Feature::WHATSAPP))->toBeTrue()
        ->and($limits->allows($salon->id, PlanLimits::WHATSAPP, 2000))->toBeTrue()
        ->and($limits->allows($salon->id, PlanLimits::WHATSAPP, 2001))->toBeFalse();

    expect(subs()->removeAddon($sub, Addon::query()->where('code', 'whatsapp')->firstOrFail()))->toBe(2633)
        ->and(Feature::enabled($salon, Feature::WHATSAPP))->toBeFalse();
});

it('applies coupons once, for some months, or forever — each salon once', function () {
    ['salon' => $salon] = $this->makeSalon();
    ['salon' => $other] = $this->makeSalon('salon-b');
    Coupon::query()->create(['code' => 'LAUNCH25', 'calc' => 'percent', 'value' => 2500, 'duration' => 'repeating', 'duration_months' => 2]);
    Coupon::query()->create(['code' => 'ONCE50', 'calc' => 'fixed', 'value' => 5000, 'currency' => 'QAR', 'duration' => 'once', 'max_redemptions' => 1]);
    Coupon::query()->create(['code' => 'PROONLY', 'calc' => 'percent', 'value' => 1000, 'duration' => 'forever', 'plan_codes' => ['professional']]);

    $sub = subs()->startTrial($salon, plan('starter'), 1);
    subs()->applyCoupon($sub, 'launch25');
    expect(fn () => subs()->applyCoupon($sub, 'PROONLY'))->toThrow(AppException::class)
        ->and(fn () => subs()->applyCoupon($sub->refresh(), 'LAUNCH25'))->toThrow(AppException::class); // once per salon

    $this->travelTo(now()->setDate(2026, 11, 15)->setTime(12, 0));
    app(RunBilling::class)(); // trial converts
    expect(PlatformInvoice::query()->latest('id')->first()->discount_amount)->toBe(7475); // 25% of 299.00

    $admin = PlatformAdmin::factory()->create();
    foreach (['2026-12-15', '2027-01-15', '2027-02-15'] as $d) {
        PlatformInvoice::query()->where('status', 'open')->each(fn ($i) => app(PlatformPayments::class)->recordManual($i, 'transfer', $admin));
        $this->travelTo(CarbonImmutable::parse($d.' 12:00'));
        app(RunBilling::class)();
    }
    $discounts = PlatformInvoice::query()->where('salon_id', $salon->id)->orderBy('id')->pluck('discount_amount')->all();
    expect($discounts)->toBe([7475, 7475, 0, 0]); // two months, then full price

    $osub = subs()->subscribe($other, plan('starter'), 1, Coupon::query()->where('code', 'ONCE50')->firstOrFail());
    expect(PlatformInvoice::query()->where('salon_id', $other->id)->sole()->total_amount)->toBe(24900)
        ->and($osub->refresh()->coupon_id)->toBeNull(); // used up
    ['salon' => $third] = $this->makeSalon('salon-c');
    $tsub = subs()->startTrial($third, plan('starter'), 1);
    expect(fn () => subs()->applyCoupon($tsub, 'ONCE50'))->toThrow(AppException::class); // max redemptions
});

it('runs dunning: past due, reminders, grace, suspension — and payment restores everything', function () {
    ['salon' => $salon] = $this->makeSalon();
    $sub = subs()->subscribe($salon, plan('starter'), 1); // due 2026-11-08
    $invoice = PlatformInvoice::query()->sole();
    expect($invoice->due_at->toDateString())->toBe('2026-11-08');
    $mails = fn () => NotificationLog::query()->withoutGlobalScopes()->where('event_key', 'billing.payment_overdue')->where('channel', 'email')->count();

    $this->travelTo(now()->setDate(2026, 11, 9)->setTime(10, 0)); // 1 day late
    app(RunBilling::class)();
    expect($sub->refresh()->status)->toBe('past_due')->and($mails())->toBe(1);
    app(RunBilling::class)(); // same day: nothing new
    expect($mails())->toBe(1);

    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0)); // 3 days
    app(RunBilling::class)();
    expect($mails())->toBe(2)->and($invoice->refresh()->reminders_sent)->toBe(2);

    $this->travelTo(now()->setDate(2026, 11, 15)->setTime(10, 0)); // 7 days: third reminder, grace
    app(RunBilling::class)();
    expect($mails())->toBe(3)->and($sub->refresh()->status)->toBe('grace')->and($sub->grace_ends_at->toDateString())->toBe('2026-11-22')
        ->and($salon->refresh()->status)->toBe(Salon::STATUS_ACTIVE);

    $this->travelTo(now()->setDate(2026, 11, 22)->setTime(11, 0));
    app(RunBilling::class)();
    expect($sub->refresh()->status)->toBe('suspended')->and($salon->refresh()->status)->toBe(Salon::STATUS_SUSPENDED)
        ->and(Feature::enabled($salon, Feature::LOYALTY))->toBeTrue(); // history stays readable

    // Paid through the gateway's signed webhook.
    $link = app(PlatformPayments::class)->checkout($invoice, 'https://salon-a.example/settings/billing');
    $body = ['id' => 'evt_1', 'type' => 'charge', 'reference' => $link['payment']->provider_ref, 'status' => 'succeeded', 'amount' => 29900, 'currency' => 'QAR'];
    $payload = (string) json_encode($body);
    $this->call('POST', '/api/v1/webhooks/payments/fake', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_FAKE_SIGNATURE' => FakePaymentGateway::sign($payload)], $payload)->assertOk();

    expect($invoice->refresh()->status)->toBe('paid')->and($sub->refresh()->status)->toBe('active')
        ->and($salon->refresh()->status)->toBe(Salon::STATUS_ACTIVE)
        ->and(DB::table('gateway_webhook_events')->value('error'))->toBeNull();
});

it('lets the Super Admin record a bank transfer and void an invoice, never edit one', function () {
    ['salon' => $salon] = $this->makeSalon();
    subs()->subscribe($salon, plan('starter'), 1);
    $invoice = PlatformInvoice::query()->sole();
    $admin = PlatformAdmin::factory()->create();

    expect(fn () => $invoice->forceFill(['total_amount' => 1])->save())->toThrow(LogicException::class)
        ->and(fn () => $invoice->delete())->toThrow(LogicException::class);

    app(PlatformPayments::class)->recordManual($invoice, 'QNB transfer 4471', $admin);
    expect($invoice->refresh()->status)->toBe('paid')
        ->and(fn () => app(PlatformPayments::class)->recordManual($invoice, 'again', $admin))->toThrow(AppException::class)
        ->and(fn () => app(Invoicing::class)->void($invoice, 'wrong'))->toThrow(AppException::class);

    $second = app(Invoicing::class)->issue($salon->id, SalonSubscription::query()->sole(), 'addon', [['description' => ['en' => 'x', 'ar' => 'x'], 'amount' => 1000]], 'QAR');
    app(Invoicing::class)->void($second, 'issued by mistake');
    expect($second->refresh()->status)->toBe('void')->and($second->number)->toBe('SB-2026-000002');
});
