<?php

namespace App\Modules\Membership;

use App\Modules\Catalog\Contracts\PriceAdjuster;
use App\Modules\Membership\Listeners\MembershipListeners;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipUsage;
use App\Modules\Membership\Pricing\MembershipQuoteAdjuster;
use App\Modules\Payment\Events\PaymentFailed;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Pos\Events\PosDiscountRemoved;
use App\Modules\Pos\Events\PosOrderCompleting;
use App\Modules\Pos\Events\PosOrderOpened;
use App\Modules\Pos\Events\PosOrderRefunded;
use App\Modules\Pos\Events\PosOrderVoided;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Membership module (L6): plans, customer memberships, the usage ledger and term charges. Sold and
 * renewed through the POS (or a saved-card charge), applied at checkout and previewed in booking
 * quotes. Registered before Loyalty, so membership cover is applied first and a customer keeps
 * their loyalty reward for something the membership doesn't cover. Gated by `membership`.
 */
final class MembershipServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([MembershipQuoteAdjuster::class], PriceAdjuster::TAG);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'membership_plan' => MembershipPlan::class,
            'customer_membership' => CustomerMembership::class,
            'membership_usage' => MembershipUsage::class,
            'membership_charge' => MembershipCharge::class,
        ]);
        Event::listen(PosOrderCompleting::class, [MembershipListeners::class, 'completing']);
        Event::listen(PosDiscountRemoved::class, [MembershipListeners::class, 'discountRemoved']);
        Event::listen(PosOrderVoided::class, [MembershipListeners::class, 'voided']);
        Event::listen(PosOrderRefunded::class, [MembershipListeners::class, 'refunded']);
        Event::listen(PosOrderOpened::class, [MembershipListeners::class, 'opened']);
        Event::listen(PaymentSucceeded::class, [MembershipListeners::class, 'paymentSucceeded']);
        Event::listen(PaymentFailed::class, [MembershipListeners::class, 'paymentFailed']);
    }
}
