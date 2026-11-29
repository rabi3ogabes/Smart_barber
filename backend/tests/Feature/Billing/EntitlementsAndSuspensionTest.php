<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Contracts\PlanLimits;
use App\Core\Contracts\StorageService;
use App\Core\Contracts\UsageMeter;
use App\Core\Exceptions\AppException;
use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Actions\CheckUsage;
use App\Modules\Billing\Actions\Subscriptions;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Models\UsageAlert;
use App\Modules\Billing\Support\Entitlements;
use App\Modules\Billing\Support\FeatureSync;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Salon\Actions\SaveBranch;
use App\Modules\Staff\Actions\InviteStaff;
use Database\Seeders\BillingCatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\BookingFixture as F;

beforeEach(fn () => $this->seed(BillingCatalogSeeder::class));

function entPlan(string $code): SubscriptionPlan
{
    return SubscriptionPlan::query()->where('code', $code)->firstOrFail();
}

function codeOf(callable $fn): ?string
{
    try {
        $fn();
    } catch (AppException $e) {
        return $e->errorCode->value;
    }

    return null;
}

it('gates features per plan: Starter, Professional, Enterprise, add-ons and Super Admin overrides', function () {
    $expect = [
        'starter' => [Feature::LOYALTY => true, Feature::SMART_QUEUE => true, Feature::AI_STUDIO => false, Feature::WHATSAPP => false, Feature::INVENTORY => false, Feature::ASSISTANT => false],
        'professional' => [Feature::LOYALTY => true, Feature::AI_STUDIO => true, Feature::WHATSAPP => true, Feature::INVENTORY => true, Feature::COMMISSION => true, Feature::ADVANCED_POS => false, Feature::ASSISTANT => false],
        'enterprise' => array_fill_keys(Feature::all(), true),
    ];
    foreach ($expect as $code => $features) {
        ['salon' => $salon] = $this->makeSalon("salon-{$code}");
        app(Subscriptions::class)->startTrial($salon, entPlan($code), 1);
        foreach ($features as $key => $on) {
            expect(Feature::enabled($salon, $key))->toBe($on, "{$code}: {$key}");
        }
    }

    // The plan's AI allowance reaches the AI Studio feature row (what StudioLimits reads).
    $pro = Salon::query()->where('slug', 'salon-professional')->firstOrFail();
    $limits = Tenancy::runAs($pro, fn () => DB::table('salon_features')->where('salon_id', $pro->id)->where('feature_key', Feature::AI_STUDIO)->value('limits'));
    expect(json_decode((string) $limits, true)['generations_per_month'])->toBe(300);

    // An add-on brings its feature to a lower plan; an override wins over both.
    $starter = Salon::query()->where('slug', 'salon-starter')->firstOrFail();
    app(Subscriptions::class)->addAddon(Entitlements::subscription($starter->id), Addon::query()->where('code', 'assistant')->firstOrFail());
    expect(Feature::enabled($starter, Feature::ASSISTANT))->toBeTrue();
    Tenancy::runAs($starter, fn () => SalonFeature::query()->updateOrCreate(['feature_key' => Feature::INVENTORY], ['enabled' => true, 'source' => 'override']));
    app(FeatureSync::class)($starter->id);
    expect(Feature::enabled($starter, Feature::INVENTORY))->toBeTrue(); // survives a recompute
});

it('hard-stops branches, staff seats and storage at the plan limit — never bookings', function () {
    $f = F::make($this);
    app(Subscriptions::class)->startTrial($f->salon, entPlan('starter'), 1); // 1 branch, 5 seats, 5 GB
    $limits = app(PlanLimits::class);

    // Branches: already 1 of 1.
    expect(codeOf(fn () => Tenancy::runAs($f->salon, fn () => app(SaveBranch::class)(null, ['name' => ['ar' => 'لوسيل', 'en' => 'Lusail'], 'timezone' => 'Asia/Qatar']))))->toBe('PLAN_LIMIT_REACHED');

    // Staff seats: owner + 2 barbers = 3; two invitations fill it, the sixth seat is refused.
    $invite = fn (string $email) => Tenancy::runAs($f->salon, function () use ($f, $email) {
        Tenancy::set($f->salon, $f->owner->membershipIn((int) $f->salon->id));

        return app(InviteStaff::class)($f->owner, ['email' => $email, 'name' => 'New', 'roles' => [P::RECEPTIONIST], 'branches' => [$f->branch->public_id]]);
    });
    $invite('r1@example.com');
    $invite('r2@example.com');
    expect(codeOf(fn () => $invite('r3@example.com')))->toBe('PLAN_LIMIT_REACHED');

    // Storage: a file that would pass 5 GB is refused before it is written.
    Storage::fake('media');
    DB::table('media')->insert(['salon_id' => $f->salon->id, 'collection' => 'x', 'disk' => 'media', 'path' => 'x', 'mime' => 'image/jpeg',
        'size_bytes' => 4294967295, 'visibility' => 'private', 'contains_pii' => false, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('media')->insert(['salon_id' => $f->salon->id, 'collection' => 'x', 'disk' => 'media', 'path' => 'y', 'mime' => 'image/jpeg',
        'size_bytes' => 1073741000, 'visibility' => 'private', 'contains_pii' => false, 'created_at' => now(), 'updated_at' => now()]);
    expect(codeOf(fn () => Tenancy::runAs($f->salon, fn () => app(StorageService::class)->store(UploadedFile::fake()->image('a.jpg')->size(10), 'test'))))->toBe('PLAN_LIMIT_REACHED');

    // WhatsApp: Starter has no allowance, so the router suppresses with plan_limit.
    expect($limits->allows($f->salon->id, PlanLimits::WHATSAPP))->toBeFalse();

    // Bookings past the monthly limit still go through (limit set to 1 by an override).
    DB::table('salon_subscriptions')->where('salon_id', $f->salon->id)->update(['limit_overrides' => json_encode(['bookings_per_month' => 1])]);
    expect($limits->allows($f->salon->id, PlanLimits::BOOKINGS))->toBeTrue();
    $h = $this->customerHeaders(CustomerAccount::query()->create(['phone' => '+97455111222', 'name' => 'Omar', 'locale' => 'ar']));
    $this->postJson('/api/v1/customer/bookings', ['branch' => $f->branch->public_id, 'services' => [$f->haircut->public_id], 'barber' => $f->barberA->public_id,
        'starts_at' => F::at('10:00')->toIso8601ZuluString()], $h + ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();
    expect(collect(Entitlements::meters($f->salon->id))->firstWhere('key', 'bookings_per_month')['level'])->toBe('reached');
});

it('warns owners once at 80% and once at 100% per meter and month', function () {
    ['salon' => $salon, 'owner' => $owner] = $this->makeSalon();
    app(Subscriptions::class)->startTrial($salon, entPlan('professional'), 1); // 300 AI generations
    $meter = app(UsageMeter::class);
    $meter->record($salon->id, 'ai_generation', 240);
    expect(app(CheckUsage::class)())->toBe(1)->and(app(CheckUsage::class)())->toBe(0);
    $meter->record($salon->id, 'ai_generation', 60);
    expect(app(CheckUsage::class)())->toBe(1);

    $events = NotificationLog::query()->withoutGlobalScopes()->where('notifiable_id', $owner->id)->where('channel', 'email')->pluck('event_key')->all();
    expect($events)->toBe(['billing.usage_warning', 'billing.limit_reached'])
        ->and(app(PlanLimits::class)->allows($salon->id, PlanLimits::AI_GENERATIONS))->toBeFalse();
});

it('treats a zero allowance as "not in the plan": no warning emails, but still a hard stop', function () {
    ['salon' => $salon] = $this->makeSalon();
    app(Subscriptions::class)->startTrial($salon, entPlan('starter'), 1); // AI 0, WhatsApp 0
    $meters = collect(Entitlements::meters($salon->id))->keyBy('key');
    expect($meters['whatsapp_messages_per_month']['level'])->toBe('not_included')->and($meters['ai_generations_per_month']['percent'])->toBeNull()
        ->and(app(PlanLimits::class)->allows($salon->id, PlanLimits::WHATSAPP))->toBeFalse();
    app(CheckUsage::class)(); // branches are 1 of 1 — that one is a real "limit reached"
    expect(UsageAlert::query()->pluck('meter')->all())->toBe(['branches']);
});

it('makes a suspended salon read-only: dashboard and staff writes refused, billing still payable, customers can’t book', function () {
    $f = F::make($this);
    app(Subscriptions::class)->subscribe($f->salon, entPlan('starter'), 1);
    $f->salon->forceFill(['status' => Salon::STATUS_SUSPENDED])->save();
    $url = fn (string $p) => $this->salonUrl($f->salon, $p);

    $this->actingAs($f->owner, 'web')->get($url('/'))->assertOk()
        ->assertInertia(fn ($p) => $p->where('account.readOnly', true)->where('account.openInvoice.number', 'SB-'.now()->year.'-000001'));
    $this->postJson($url('/customers'), ['name' => 'Walk-in', 'phone' => '+97455000999'])->assertStatus(423)->assertJsonPath('code', 'SALON_READ_ONLY');
    $this->get($url('/settings/billing'))->assertOk();
    $invoice = PlatformInvoice::query()->sole();
    $this->postJson($url("/settings/billing/invoices/{$invoice->public_id}/pay"))->assertOk()->assertJsonStructure(['data' => ['redirect_url']]);

    $staff = $this->staffHeaders(User::query()->findOrFail($f->barberA->user_id), $f->salon);
    $this->getJson('/api/v1/staff/me', $staff)->assertOk();
    $this->postJson('/api/v1/staff/bookings', [], $staff + ['Idempotency-Key' => (string) Str::uuid()])->assertStatus(423);

    $h = $this->customerHeaders(CustomerAccount::query()->create(['phone' => '+97455111222', 'name' => 'Omar', 'locale' => 'ar']));
    $this->getJson("/api/v1/salons/{$f->salon->slug}")->assertOk()->assertJsonPath('data.accepting_bookings', false);
    $this->postJson('/api/v1/customer/bookings', ['branch' => $f->branch->public_id, 'services' => [$f->haircut->public_id], 'barber' => $f->barberA->public_id,
        'starts_at' => F::at('10:00')->toIso8601ZuluString()], $h + ['Idempotency-Key' => (string) Str::uuid()])
        ->assertStatus(403)->assertJsonPath('code', 'SALON_SUSPENDED');
    $this->getJson('/api/v1/customer/bookings', $h)->assertOk(); // history still there
});

it('keeps billing isolated: salon A never sees or pays salon B invoices', function () {
    ['salon' => $a, 'owner' => $ownerA] = $this->makeSalon('salon-a');
    ['salon' => $b] = $this->makeSalon('salon-b');
    $this->enableTwoFactor($ownerA);
    app(Subscriptions::class)->subscribe($a, entPlan('starter'), 1);
    app(Subscriptions::class)->subscribe($b, entPlan('professional'), 1);
    $bInvoice = PlatformInvoice::query()->where('salon_id', $b->id)->sole();
    $url = fn (string $p) => $this->salonUrl($a, $p);

    $this->actingAs($ownerA, 'web')->get($url('/settings/billing'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Settings/Billing')->has('invoices', 1)->where('subscription.plan.code', 'starter'));
    $this->get($url("/settings/billing/invoices/{$bInvoice->public_id}/pdf"))->assertNotFound();
    $this->postJson($url("/settings/billing/invoices/{$bInvoice->public_id}/pay"))->assertNotFound();

    // Only owners manage billing; an accountant reads it, a receptionist sees nothing.
    $acct = $this->memberOf($a, P::ACCOUNTANT);
    $this->enableTwoFactor($acct);
    $this->actingAs($acct, 'web')->get($url('/settings/billing'))->assertOk()->assertInertia(fn ($p) => $p->where('canManage', false));
    $this->postJson($url('/settings/billing/cancel'))->assertForbidden();
    $rc = $this->memberOf($a, P::RECEPTIONIST);
    $this->enableTwoFactor($rc);
    $this->actingAs($rc, 'web')->get($url('/settings/billing'))->assertForbidden();
});
