<?php

namespace App\Modules\Billing;

use App\Core\Contracts\PlanLimits;
use App\Modules\Billing\Actions\PlatformPayments;
use App\Modules\Billing\Actions\SupportAccess;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\Impersonation;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\PlatformPayment;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Support\Entitlements;
use App\Modules\Payment\Events\GatewayWebhookUnmatched;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Billing (L8, ADR-019): the platform's plans, add-ons, subscriptions, invoices, dunning,
 * entitlements and usage meters, plus support access (impersonation) for the Super Admin console.
 */
final class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlanLimits::class, Entitlements::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'subscription_plan' => SubscriptionPlan::class, 'addon' => Addon::class, 'coupon' => Coupon::class,
            'salon_subscription' => SalonSubscription::class, 'platform_invoice' => PlatformInvoice::class,
            'platform_payment' => PlatformPayment::class, 'impersonation' => Impersonation::class,
        ]);
        Event::listen(Logout::class, fn (Logout $e) => $e->guard === 'web' ? app(SupportAccess::class)->markEnded(request(), 'signed_out') : null);
        Event::listen(GatewayWebhookUnmatched::class, fn (GatewayWebhookUnmatched $e) => app(PlatformPayments::class)->handleWebhook($e->provider, $e->webhook));
    }
}
