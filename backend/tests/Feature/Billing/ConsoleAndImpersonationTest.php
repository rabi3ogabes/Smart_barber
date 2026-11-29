<?php

use App\Core\Audit\AuditLog;
use App\Core\Features\Feature;
use App\Core\Identity\Models\PlatformAdmin;
use App\Modules\Billing\Actions\Subscriptions;
use App\Modules\Billing\Actions\SupportAccess;
use App\Modules\Billing\Models\Impersonation;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Support\Entitlements;
use App\Modules\Billing\Support\PlatformSettings;
use App\Modules\Notification\Models\NotificationLog;
use Database\Seeders\BillingCatalogSeeder;

beforeEach(fn () => $this->seed(BillingCatalogSeeder::class));

function consoleAdmin(object $test): PlatformAdmin
{
    $admin = PlatformAdmin::factory()->create(['name' => 'Noor (Support)']);
    $test->enableTwoFactor($admin);

    return $admin;
}

it('shows the overview from real data and lets admins manage plans, coupons and settings', function () {
    ['salon' => $salon] = $this->makeSalon();
    app(Subscriptions::class)->subscribe($salon, SubscriptionPlan::query()->where('code', 'professional')->firstOrFail(), 12);
    ['salon' => $trial] = $this->makeSalon('salon-b');
    app(Subscriptions::class)->startTrial($trial, SubscriptionPlan::query()->where('code', 'starter')->firstOrFail(), 1);
    $admin = consoleAdmin($this);

    // 12-month Professional at 5,966.00 → MRR 497.17, ARR 5,966.04. The trial adds nothing.
    $this->actingAs($admin, 'platform')->get($this->adminUrl('/'))->assertOk()->assertInertia(fn ($p) => $p->component('Platform/Overview')
        ->where('metrics.salons.total', 2)->where('metrics.mrr.0.amount', 49717)->where('metrics.arr.0.amount', 596604)->where('metrics.trials.active', 1));

    $pro = SubscriptionPlan::query()->where('code', 'professional')->firstOrFail();
    $this->putJson($this->adminUrl("/plans/{$pro->public_id}"), [
        'name' => ['en' => 'Professional', 'ar' => 'الاحترافية'], 'currency' => 'QAR', 'prices' => ['1' => 64900, '12' => 649000],
        'limits' => ['branches' => 3, 'staff_seats' => 20], 'features' => ['loyalty', 'ai_studio'], 'trial_days' => 14,
    ])->assertOk()->assertJsonPath('data.prices.0.price.amount', 64900);
    expect(Feature::enabled($salon, 'inventory'))->toBeFalse(); // re-computed for subscribers

    $this->postJson($this->adminUrl('/coupons'), ['code' => 'gulf10', 'calc' => 'percent', 'value' => 1000, 'duration' => 'forever'])->assertCreated()->assertJsonPath('data.code', 'GULF10');
    $this->putJson($this->adminUrl('/settings'), ['billing' => ['invoice_due_days' => 10, 'grace_days' => 5, 'suspend_after_grace_days' => 5, 'reminder_days' => [3, 1], 'tax_rate_bp' => 0],
        'platform' => ['support_email' => 'help@smartbarber.app']]);
    expect($this->getJson($this->adminUrl('/settings'))->status())->toBe(200);
    expect(PlatformSettings::get('billing.reminder_days'))->toBe([1, 3]);
    foreach (['/salons', "/salons/{$salon->public_id}", '/plans', '/subscriptions', '/coupons', '/invoices', '/settings', '/audit-log', '/health'] as $page) {
        $this->get($this->adminUrl($page))->assertOk();
    }

    // Without a platform session the console sends you to its login.
    app('auth')->forgetGuards();
    $this->flushSession();
    $this->get($this->adminUrl('/salons'))->assertRedirect();
});

it('records bank transfers and manual suspension from the console, with the reason in the audit log', function () {
    ['salon' => $salon] = $this->makeSalon();
    app(Subscriptions::class)->subscribe($salon, SubscriptionPlan::query()->where('code', 'starter')->firstOrFail(), 1);
    $invoice = PlatformInvoice::query()->sole();
    $admin = consoleAdmin($this);
    $this->actingAs($admin, 'platform');

    $this->postJson($this->adminUrl("/salons/{$salon->public_id}/subscription/status"), ['status' => 'suspended', 'reason' => 'Chargeback on card'])->assertOk();
    expect($salon->refresh()->status)->toBe('suspended');
    $this->postJson($this->adminUrl("/invoices/{$invoice->public_id}/mark-paid"), ['note' => 'QNB transfer 9912'])->assertOk()->assertJsonPath('data.status', 'paid');
    $this->postJson($this->adminUrl("/salons/{$salon->public_id}/subscription/status"), ['status' => 'active', 'reason' => 'Resolved with the bank'])->assertOk();
    expect($salon->refresh()->status)->toBe('active');

    $log = AuditLog::query()->where('event', 'billing.status_set')->orderBy('id')->get();
    expect($log)->toHaveCount(2)->and($log[0]->new_values['reason'])->toBe('Chargeback on card')
        ->and($log[0]->actor_type)->toBe((new PlatformAdmin)->getMorphClass())->and($log[0]->actor_id)->toBe($admin->id);

    $this->putJson($this->adminUrl("/salons/{$salon->public_id}/overrides"), ['features' => ['inventory' => 'on'], 'limits' => ['branches' => 4]])->assertOk();
    expect(Feature::enabled($salon, 'inventory'))->toBeTrue()
        ->and(collect(Entitlements::meters($salon->id))->firstWhere('key', 'branches')['limit'])->toBe(4);
});

it('logs support access end to end: reason, one-time link, audited changes, owner told and shown', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    $admin = consoleAdmin($this);

    $this->actingAs($admin, 'platform')->postJson($this->adminUrl("/salons/{$salon->public_id}/impersonate"), ['reason' => 'short'])->assertStatus(422);
    $this->getJson($this->salonUrl($salon, '/support-access/'.str_repeat('a', 48)))->assertStatus(410)->assertJsonPath('code', 'IMPERSONATION_INVALID');
    $url = $this->postJson($this->adminUrl("/salons/{$salon->public_id}/impersonate"), ['reason' => 'Owner asked for help with opening hours (ticket 118)'])
        ->assertCreated()->json('data.redirect_url');
    $path = (string) parse_url($url, PHP_URL_PATH);
    expect(AuditLog::query()->where('event', 'support.access_requested')->sole()->actor_id)->toBe($admin->id);
    app('auth')->forgetGuards();
    $this->flushSession();

    // Redeem on the salon's subdomain: signed in as the owner, without the owner's 2FA.
    $this->get($this->salonUrl($salon, $path))->assertRedirect('/');
    $this->assertAuthenticatedAs($owner, 'web');
    $this->get($this->salonUrl($salon, '/'))->assertOk()->assertInertia(fn ($p) => $p->where('account.impersonation.admin', 'Noor (Support)'));

    // A change made in the session carries the admin as impersonator.
    $this->postJson($this->salonUrl($salon, '/customers'), ['name' => 'Walk-in', 'phone' => '+97455000777'])->assertSuccessful();
    $changed = AuditLog::query()->whereNotNull('impersonator_id')->get();
    expect($changed)->not->toBeEmpty()->and($changed->every(fn ($a) => $a->impersonator_id === $admin->id))->toBeTrue();

    // The owners are told, and Settings → Support access lists the session with its reason.
    expect(NotificationLog::query()->withoutGlobalScopes()->where('event_key', 'security.support_access')->where('notifiable_id', $owner->id)->exists())->toBeTrue();
    $this->get($this->salonUrl($salon, '/settings/support-access'))->assertOk()->assertInertia(fn ($p) => $p->component('Settings/SupportAccess')
        ->where('sessions.0.admin', 'Noor (Support)')->where('sessions.0.reason', 'Owner asked for help with opening hours (ticket 118)'));

    // Ending it signs out and closes the row; the link can't be used twice.
    $this->post($this->salonUrl($salon, '/support-access/end'));
    $this->assertGuest('web');
    expect(Impersonation::query()->sole()->ended_at)->not->toBeNull()
        ->and(AuditLog::query()->where('event', 'support.access_ended')->exists())->toBeTrue();
    $this->get($this->salonUrl($salon, $path))->assertRedirect()->assertSessionHas('error');
    $this->assertGuest('web');
});

it('refuses expired links, links for another salon, and sessions past an hour', function () {
    ['salon' => $a] = $this->makeSalon('salon-a');
    ['salon' => $b] = $this->makeSalon('salon-b');
    $admin = consoleAdmin($this);
    $start = fn ($salon) => app(SupportAccess::class)->start($salon, $admin, 'Checking a billing question', null)['url'];

    $path = (string) parse_url($start($a), PHP_URL_PATH);
    $this->get($this->salonUrl($b, $path))->assertRedirect()->assertSessionHas('error'); // wrong salon
    $this->assertGuest('web');

    $path = (string) parse_url($start($a), PHP_URL_PATH);
    $this->travel(6)->minutes();
    $this->get($this->salonUrl($a, $path))->assertRedirect()->assertSessionHas('error'); // expired link
    $this->assertGuest('web');

    $path = (string) parse_url($start($a), PHP_URL_PATH);
    $this->get($this->salonUrl($a, $path))->assertRedirect('/');
    $this->travel(61)->minutes();
    $this->get($this->salonUrl($a, '/'))->assertRedirect('/login');
    $this->assertGuest('web');
    expect(AuditLog::query()->where('event', 'support.access_ended')->sole()->new_values['why'])->toBe('expired');
});
