<?php

use App\Core\Audit\AuditLog;
use App\Core\Identity\Models\AccountMedia;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\Device;
use App\Core\Identity\Models\OtpCode;
use App\Core\Identity\Models\PersonalAccessToken;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Models\RefreshToken;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\BelongsToSalon;
use App\Core\Tenancy\BelongsToSalonOrPlatform;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\BillingCredit;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\Impersonation;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\PlatformPayment;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionAddon;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Models\SupportNote;
use App\Modules\Billing\Models\UsageAlert;
use App\Modules\Payment\Models\GatewayWebhookEvent;
use App\Modules\Wallet\Models\WalletSettings;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\Finder\Finder;

/**
 * Models that are deliberately NOT tenant-scoped (ADR-001). Adding a model here needs a reason.
 */
const NON_TENANT_MODELS = [
    Salon::class => 'the tenant root',
    User::class => 'global staff identity; access via memberships',
    CustomerAccount::class => 'global customer identity',
    PlatformAdmin::class => 'platform identity',
    OtpCode::class => 'pre-authentication',
    RefreshToken::class => 'identity-level; salon_id nullable',
    PersonalAccessToken::class => 'identity-level; salon_id nullable',
    Device::class => 'owned by an identity; salon_id nullable',
    AuditLog::class => 'salon_id nullable for platform events',
    AccountMedia::class => 'owned by a global customer account (avatar), ADR-009',
    GatewayWebhookEvent::class => 'arrives before its salon is known; salon_id is filled once the payment is found',
    // Phase 14 (ADR-019): platform billing data. Written only by Billing on the server; every read
    // filters on salon_id explicitly (tests: BillingIsolationTest).
    SubscriptionPlan::class => 'platform catalog',
    PlanFeature::class => 'platform catalog',
    Addon::class => 'platform catalog',
    Coupon::class => 'platform catalog',
    SalonSubscription::class => 'platform billing; salon_id set by the server, filtered explicitly',
    SubscriptionAddon::class => 'child of a subscription',
    PlatformInvoice::class => 'platform invoice to a salon; filtered by salon_id explicitly',
    PlatformPayment::class => 'payment of a platform invoice',
    BillingCredit::class => 'platform credit ledger per salon',
    UsageAlert::class => 'platform usage alerts per salon',
    Impersonation::class => 'Super Admin support sessions; read by salon_id explicitly',
    SupportNote::class => 'Super Admin notes; never shown to salons',
    // Phase 16 (ADR-021): platform wallet credentials, edited only by the Super Admin.
    WalletSettings::class => 'platform credentials (Apple/Google Wallet); no salon data',
];

/**
 * @return list<class-string<Model>>
 */
function appModels(): array
{
    $classes = [];
    foreach ((new Finder)->files()->in(app_path())->name('*.php') as $file) {
        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    return $classes;
}

it('makes every model tenant-scoped or explicitly allow-listed', function () {
    foreach (appModels() as $class) {
        $traits = class_uses_recursive($class);
        $scoped = in_array(BelongsToSalon::class, $traits, true) || in_array(BelongsToSalonOrPlatform::class, $traits, true);
        expect($scoped || array_key_exists($class, NON_TENANT_MODELS))
            ->toBeTrue("{$class} must use BelongsToSalon (or BelongsToSalonOrPlatform) or be added to NON_TENANT_MODELS with a reason");
    }
});

it('never makes salon_id mass-assignable', function () {
    foreach (appModels() as $class) {
        expect((new $class)->getFillable())->not->toContain('salon_id', "{$class} lists salon_id in \$fillable");
    }
});

arch('core does not depend on modules')
    ->expect('App\Core')
    ->not->toUse('App\Modules');

arch('no debugging calls')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('no floats for money: Money never accepts floats')
    ->expect('App\Core\Money\Money')
    ->not->toUse(['floatval']);

arch('controllers stay thin and final')
    ->expect('App\Core\Identity\Http\Controllers\Api')
    ->toBeFinal();
