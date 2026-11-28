<?php

namespace App\Modules\Loyalty;

use App\Modules\Catalog\Contracts\PriceAdjuster;
use App\Modules\Loyalty\Listeners\LoyaltyListeners;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Pricing\LoyaltyQuoteAdjuster;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Pos\Events\PosDiscountRemoved;
use App\Modules\Pos\Events\PosOrderCompleted;
use App\Modules\Pos\Events\PosOrderOpened;
use App\Modules\Pos\Events\PosOrderRefunded;
use App\Modules\Pos\Events\PosOrderVoided;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Loyalty module (L6): punch cards and points on an append-only ledger, earned from POS sales and
 * spent at the till or shown in booking quotes. Gated by the salon's `loyalty` feature.
 */
final class LoyaltyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([LoyaltyQuoteAdjuster::class], PriceAdjuster::TAG);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'loyalty_program' => LoyaltyProgram::class,
            'loyalty_account' => LoyaltyAccount::class,
            'loyalty_transaction' => LoyaltyTransaction::class,
            'loyalty_reward' => LoyaltyReward::class,
        ]);
        Event::listen(PaymentSucceeded::class, [LoyaltyListeners::class, 'paymentSucceeded']);
        Event::listen(PosOrderCompleted::class, [LoyaltyListeners::class, 'completed']);
        Event::listen(PosOrderRefunded::class, [LoyaltyListeners::class, 'refunded']);
        Event::listen(PosDiscountRemoved::class, [LoyaltyListeners::class, 'discountRemoved']);
        Event::listen(PosOrderVoided::class, [LoyaltyListeners::class, 'voided']);
        Event::listen(PosOrderOpened::class, [LoyaltyListeners::class, 'opened']);
    }
}
