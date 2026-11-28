<?php

namespace App\Modules\Loyalty\Listeners;

use App\Core\Exceptions\AppException;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Loyalty\Actions\EarnForOrder;
use App\Modules\Loyalty\Actions\RedeemAtPos;
use App\Modules\Loyalty\Actions\ReleaseRedemption;
use App\Modules\Loyalty\Actions\ReverseForRefund;
use App\Modules\Loyalty\Pricing\LoyaltyQuoteAdjuster;
use App\Modules\Loyalty\Support\LoyaltyPrograms;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Pos\Events\PosDiscountRemoved;
use App\Modules\Pos\Events\PosOrderCompleted;
use App\Modules\Pos\Events\PosOrderOpened;
use App\Modules\Pos\Events\PosOrderRefunded;
use App\Modules\Pos\Events\PosOrderVoided;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;

/**
 * Wires loyalty to the POS and payment events. After-commit events arrive outside any request
 * tenant, so each handler works inside the order's salon. Earning listens to both the payment and
 * the completion: whichever comes last for a fully paid sale earns, and the ledger's unique source
 * makes the other a no-op.
 */
final class LoyaltyListeners
{
    public function __construct(
        private readonly EarnForOrder $earn,
        private readonly ReverseForRefund $reverse,
        private readonly ReleaseRedemption $release,
        private readonly RedeemAtPos $redeem,
    ) {}

    public function paymentSucceeded(PaymentSucceeded $event): void
    {
        $p = $event->payment;
        if ($p->kind !== PaymentKind::Payment || $p->payable_type !== (new PosOrder)->getMorphClass()) {
            return;
        }
        $this->inSalon($p->salon_id, function () use ($p) {
            $order = PosOrder::query()->find($p->payable_id);
            if ($order !== null) {
                ($this->earn)($order);
            }
        });
    }

    public function completed(PosOrderCompleted $event): void
    {
        $this->inSalon($event->order->salon_id, fn () => ($this->earn)($event->order->refresh()));
    }

    public function refunded(PosOrderRefunded $event): void
    {
        $this->inSalon($event->order->salon_id, fn () => ($this->reverse)($event->order->refresh()));
    }

    /** Inside the edit transaction (sync event): give the points or reward back atomically. */
    public function discountRemoved(PosDiscountRemoved $event): void
    {
        if ($event->discount['source'] === 'loyalty') {
            $this->release->forDiscount($event->discount['id'], 'removed');
        }
    }

    public function voided(PosOrderVoided $event): void
    {
        foreach (PosOrderDiscount::query()->where('pos_order_id', $event->order->id)->where('source', 'loyalty')->pluck('id') as $id) {
            $this->release->forDiscount((int) $id, 'voided');
        }
    }

    /**
     * A booking checkout: apply the reward its quote showed, so the customer pays what they saw.
     * Best effort — if it no longer applies, the sale simply goes on without it.
     */
    public function opened(PosOrderOpened $event): void
    {
        $this->inSalon($event->order->salon_id, function () use ($event) {
            $order = $event->order->refresh();
            if ($order->customer_id === null || ! LoyaltyPrograms::enabled($order->salon_id)) {
                return;
            }
            $reward = LoyaltyQuoteAdjuster::firstReward($order->customer_id, $order->branch_id);
            $actor = User::query()->find($order->opened_by);
            if ($reward !== null && $actor !== null) {
                try {
                    $this->redeem->reward($order, $actor, $reward);
                } catch (AppException) {
                    // Not applicable to these lines any more; staff can still apply it by hand.
                }
            }
        });
    }

    private function inSalon(int $salonId, callable $work): void
    {
        $salon = Salon::query()->find($salonId);
        if ($salon !== null) {
            Tenancy::runAs($salon, $work);
        }
    }
}
