<?php

namespace App\Modules\Membership\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Support\Memberships;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use Illuminate\Support\Facades\DB;

/**
 * Puts a membership on a POS draft: a new membership on a plan, or the next term of an existing one
 * (a manual renewal). The line is priced here — the plan's current price for a sale, the member's
 * price snapshot for a renewal — and fulfilled at checkout (FulfilMembershipSale). One membership
 * line per sale.
 */
final class SellAtPos
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function plan(PosOrder $order, MembershipPlan $plan): PosOrder
    {
        return $this->add($order, function (PosOrder $o) use ($plan) {
            if (! $plan->is_active || ! $plan->appliesAt($o->branch_id)) {
                throw new AppException(ErrorCode::MembershipPlanInvalid);
            }
            if (CustomerMembership::query()->where('customer_id', $o->customer_id)->where('plan_id', $plan->id)->whereIn('status', [CustomerMembership::ACTIVE, CustomerMembership::PAUSED])->exists()) {
                throw new AppException(ErrorCode::MembershipAlreadyActive);
            }

            return ['item_type' => 'membership_plan', 'item_id' => $plan->id, 'name' => $plan->getTranslations('name'), 'unit_price' => $plan->price];
        });
    }

    public function renewal(PosOrder $order, CustomerMembership $cm): PosOrder
    {
        return $this->add($order, function (PosOrder $o) use ($cm) {
            if ($cm->customer_id !== $o->customer_id || ! $cm->isLive() || $cm->cancelled_at !== null) {
                throw new AppException(ErrorCode::MembershipInvalidTransition);
            }
            $plan = MembershipPlan::withTrashed()->findOrFail($cm->plan_id);

            return ['item_type' => 'customer_membership', 'item_id' => $cm->id, 'name' => $plan->getTranslations('name'), 'unit_price' => $cm->price_snapshot];
        });
    }

    /**
     * @param  callable(PosOrder): array{item_type: string, item_id: int, name: array<string, string>, unit_price: int}  $line
     */
    private function add(PosOrder $order, callable $line): PosOrder
    {
        return DB::transaction(function () use ($order, $line) {
            $order = OrderLock::draft($order);
            if ($order->customer_id === null) {
                throw new AppException(ErrorCode::CustomerRequired);
            }
            if (! Memberships::enabled($order->salon_id)) {
                throw new AppException(ErrorCode::FeatureNotAvailable);
            }
            if (PosOrderItem::query()->where('pos_order_id', $order->id)->where('type', ItemType::Membership->value)->exists()) {
                throw new AppException(ErrorCode::PosItemInvalid);
            }
            PosOrderItem::query()->create($line($order) + [
                'pos_order_id' => $order->id,
                'type' => ItemType::Membership,
                'quantity' => 1,
                'tax_rate_bp' => (int) Salon::query()->findOrFail($order->salon_id)->tax_rate_bp,
                'sort_order' => (int) PosOrderItem::query()->where('pos_order_id', $order->id)->max('sort_order') + 1,
            ]);

            return $this->calculator->recalculate($order);
        });
    }
}
