<?php

namespace App\Modules\Loyalty\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Support\Ledger;
use App\Modules\Loyalty\Support\LoyaltyPrograms;
use App\Modules\Loyalty\Support\PunchCardRules;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use Illuminate\Support\Facades\DB;

/**
 * Spends loyalty on a POS draft, in one transaction with the order and the loyalty account (or the
 * reward) locked FOR UPDATE — two tills redeeming the same balance queue, and the second sees what
 * the first left. The spend is a `redeem` ledger row sourced from the discount it created, so
 * removing the discount or voiding the draft gives it back (ReleaseRedemption).
 * Loyalty discounts are earned value, so they need no manager approval themselves (a manual discount
 * added afterwards is still judged on the order's total discount).
 */
final class RedeemAtPos
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function points(PosOrder $order, User $actor, int $points): PosOrder
    {
        return DB::transaction(function () use ($order, $actor, $points) {
            $order = $this->draft($order);
            $program = LoyaltyPrograms::at($order->branch_id, LoyaltyProgram::POINTS)->first() ?? throw new AppException(ErrorCode::LoyaltyNotAvailable);
            if (PosOrderDiscount::query()->where('pos_order_id', $order->id)->where('source', 'loyalty')->where('source_ref_type', 'loyalty_program')->exists()) {
                throw new AppException(ErrorCode::LoyaltyAlreadyApplied);
            }
            $rules = $program->points();
            if ($points < $rules->minRedeem) {
                throw new AppException(ErrorCode::LoyaltyBelowMinimum, data: ['min_redeem' => $rules->minRedeem]);
            }
            $account = Ledger::lockAccount($program->id, (int) $order->customer_id);
            if ($account->points_balance < $points) {
                throw new AppException(ErrorCode::LoyaltyInsufficientPoints, data: ['balance' => $account->points_balance]);
            }
            $value = $points * $rules->pointValue;
            $discount = $this->discount($order, $actor, null, 'fixed', $value, 'loyalty_program', $program->id, 'loyalty:points');
            if ($discount->amount < $value) {
                throw new AppException(ErrorCode::LoyaltyRedeemTooLarge, data: ['max_points' => intdiv($discount->amount, $rules->pointValue)]);
            }
            Ledger::post($account, 'redeem', -$points, 0, 'pos_order_discount', $discount->id, ['reason' => 'pos'], $actor);

            return $order;
        }, attempts: 3);
    }

    public function reward(PosOrder $order, User $actor, LoyaltyReward $reward): PosOrder
    {
        return DB::transaction(function () use ($order, $actor, $reward) {
            $order = $this->draft($order);
            $reward = LoyaltyReward::query()->whereKey($reward->id)->lockForUpdate()->firstOrFail();
            if ($reward->status !== 'available' || $reward->customer_id !== $order->customer_id || ($reward->expires_at !== null && $reward->expires_at->isPast())) {
                throw new AppException(ErrorCode::LoyaltyRewardUnavailable);
            }
            $program = LoyaltyProgram::query()->find($reward->program_id);
            if ($program === null || ! $program->appliesAt($order->branch_id)) {
                throw new AppException(ErrorCode::LoyaltyNotAvailable);
            }
            if (PosOrderDiscount::query()->where('pos_order_id', $order->id)->where('source', 'loyalty')->where('source_ref_type', 'loyalty_reward')->exists()) {
                throw new AppException(ErrorCode::LoyaltyAlreadyApplied); // one reward per sale
            }
            $rules = $program->punchCard();
            $line = match ($rules->rewardType) {
                PunchCardRules::REWARD_FREE_SERVICE => $this->freeLine($order, ItemType::Service, 'service', $rules->rewardServiceId),
                PunchCardRules::REWARD_FREE_ADDON => $this->freeLine($order, ItemType::Addon, 'service_addon', $rules->rewardAddonId),
                default => null,
            };
            $discount = $line !== null
                ? $this->discount($order, $actor, $line, 'percent', 10000, 'loyalty_reward', $reward->id, 'loyalty:reward')
                : $this->discount($order, $actor, null, 'percent', $rules->rewardDiscountBp, 'loyalty_reward', $reward->id, 'loyalty:reward');
            if ($discount->amount === 0) {
                throw new AppException(ErrorCode::LoyaltyRewardNotApplicable);
            }
            $tx = Ledger::post(Ledger::lockAccount($program->id, $reward->customer_id), 'redeem', 0, 0, 'pos_order_discount', $discount->id, ['reason' => 'reward'], $actor);
            $reward->forceFill(['status' => 'redeemed', 'redeemed_transaction_id' => $tx->id])->save();

            return $order;
        }, attempts: 3);
    }

    private function draft(PosOrder $order): PosOrder
    {
        $order = OrderLock::draft($order);
        if ($order->customer_id === null) {
            throw new AppException(ErrorCode::CustomerRequired);
        }
        if (! LoyaltyPrograms::enabled($order->salon_id)) {
            throw new AppException(ErrorCode::FeatureNotAvailable);
        }

        return $order;
    }

    /** The first matching line not already covered by loyalty or a membership. */
    private function freeLine(PosOrder $order, ItemType $type, string $morph, ?int $id): PosOrderItem
    {
        $covered = PosOrderDiscount::query()->where('pos_order_id', $order->id)->whereIn('source', ['loyalty', 'membership'])->whereNotNull('pos_order_item_id')->pluck('pos_order_item_id');

        return PosOrderItem::query()->where('pos_order_id', $order->id)->where('type', $type->value)->where('item_type', $morph)->where('item_id', $id)
            ->whereNotIn('id', $covered)->orderBy('id')->first() ?? throw new AppException(ErrorCode::LoyaltyRewardNotApplicable);
    }

    private function discount(PosOrder $order, User $actor, ?PosOrderItem $line, string $calc, int $value, string $refType, int $refId, string $reason): PosOrderDiscount
    {
        $discount = PosOrderDiscount::query()->create([
            'pos_order_id' => $order->id,
            'pos_order_item_id' => $line?->id,
            'source' => 'loyalty',
            'source_ref_type' => $refType,
            'source_ref_id' => $refId,
            'calc' => $calc,
            'value' => $value,
            'reason' => $reason,
            'applied_by' => $actor->id,
        ]);
        $this->calculator->recalculate($order);

        return $discount->refresh();
    }
}
