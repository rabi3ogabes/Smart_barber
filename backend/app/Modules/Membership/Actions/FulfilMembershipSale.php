<?php

namespace App\Modules\Membership\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Support\Memberships;
use App\Modules\Membership\Support\Terms;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use Carbon\CarbonImmutable;

/**
 * Runs INSIDE the checkout transaction (PosOrderCompleting): a membership line starts the
 * membership, a renewal line pays its next term — each with a paid charge row. If anything is wrong
 * (another active membership on the plan, a membership no longer renewable) the whole checkout rolls
 * back: the customer is never charged for something they didn't get.
 */
final class FulfilMembershipSale
{
    public function __invoke(PosOrder $order): void
    {
        $lines = PosOrderItem::query()->where('pos_order_id', $order->id)->where('type', ItemType::Membership->value)->get();
        if ($lines->isEmpty()) {
            return;
        }
        if ($order->customer_id === null) {
            throw new AppException(ErrorCode::CustomerRequired);
        }
        $tz = Terms::timezone($order->branch_id);
        $today = Terms::today($tz);
        foreach ($lines as $line) {
            if ($line->item_type === 'membership_plan') {
                $this->start($order, $line, $today);
            } elseif ($line->item_type === 'customer_membership') {
                $this->renew($order, $line, $today);
            }
        }
    }

    private function start(PosOrder $order, PosOrderItem $line, CarbonImmutable $today): void
    {
        $plan = MembershipPlan::withTrashed()->findOrFail($line->item_id);
        $live = CustomerMembership::query()->where('customer_id', $order->customer_id)->where('plan_id', $plan->id)
            ->whereIn('status', [CustomerMembership::ACTIVE, CustomerMembership::PAUSED])->lockForUpdate()->exists();
        if ($live) {
            throw new AppException(ErrorCode::MembershipAlreadyActive);
        }
        $cm = Memberships::start($plan, (int) $order->customer_id, $order->branch_id, $line->unit_price, $order->currency, $today);
        MembershipCharge::query()->create([
            'customer_membership_id' => $cm->id, 'pos_order_id' => $order->id, 'kind' => 'purchase', 'status' => 'paid',
            'period_start' => $cm->period_starts_on->toDateString(), 'period_end' => $cm->ends_on->toDateString(),
        ]);
    }

    private function renew(PosOrder $order, PosOrderItem $line, CarbonImmutable $today): void
    {
        $cm = CustomerMembership::query()->whereKey($line->item_id)->lockForUpdate()->first();
        if ($cm === null || $cm->customer_id !== $order->customer_id || ! $cm->isLive() || $cm->cancelled_at !== null) {
            throw new AppException(ErrorCode::MembershipInvalidTransition);
        }
        $start = Memberships::nextStart($cm);
        $charge = MembershipCharge::query()->where('customer_membership_id', $cm->id)->where('period_start', $start->toDateString())->lockForUpdate()->first();
        if ($charge?->status === 'paid') {
            throw new AppException(ErrorCode::MembershipInvalidTransition); // that term is already paid
        }
        $charge ??= new MembershipCharge(['customer_membership_id' => $cm->id, 'kind' => 'renewal', 'period_start' => $start->toDateString(), 'period_end' => $start->toDateString()]);
        $charge->forceFill(['pos_order_id' => $order->id, 'status' => 'pending'])->save();
        Memberships::extend($cm, $charge, $today);
    }
}
