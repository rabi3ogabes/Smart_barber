<?php

namespace App\Modules\Membership\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipPlanService;
use App\Modules\Membership\Models\MembershipUsage;
use App\Modules\Membership\Support\ApplyResult;
use App\Modules\Membership\Support\Memberships;
use App\Modules\Membership\Support\Terms;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use Illuminate\Support\Facades\DB;

/**
 * Applies the customer's memberships to a POS draft, in ONE transaction with the order and every
 * membership row locked FOR UPDATE (usage is checked and recorded inside it, so two tills can't both
 * spend the last use):
 *  - each included service line is covered (100 % line discount) while the term's quantity — or the
 *    fair-use cap of an unlimited service — and the plan's uses per day allow; each cover writes a
 *    `use` row in the usage ledger;
 *  - the other services, add-ons and products get the plan's extras discount — including an
 *    included service over its limit (the result says which limit, for the till to explain).
 * The membership must be active (not paused), inside its paid term and valid at the branch.
 */
final class ApplyMembership
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function __invoke(PosOrder $order, User $actor): ApplyResult
    {
        return DB::transaction(function () use ($order, $actor) {
            $order = OrderLock::draft($order);
            if ($order->customer_id === null) {
                throw new AppException(ErrorCode::CustomerRequired);
            }
            if (! Memberships::enabled($order->salon_id)) {
                throw new AppException(ErrorCode::FeatureNotAvailable);
            }
            $tz = Terms::timezone($order->branch_id);
            $today = Terms::today($tz);
            $memberships = CustomerMembership::query()->where('customer_id', $order->customer_id)->where('status', CustomerMembership::ACTIVE)
                ->orderBy('id')->lockForUpdate()->get();
            $plans = MembershipPlan::withTrashed()->whereIn('id', $memberships->pluck('plan_id'))->get()->keyBy('id');
            $usable = $memberships->filter(fn (CustomerMembership $cm) => Terms::usable($cm, $plans[$cm->plan_id], $order->branch_id, $today))->values();
            if ($usable->isEmpty()) {
                throw new AppException(ErrorCode::MembershipNotUsable);
            }
            $included = MembershipPlanService::query()->whereIn('plan_id', $usable->pluck('plan_id'))->get()->groupBy('plan_id');
            $existing = PosOrderDiscount::query()->where('pos_order_id', $order->id)->whereIn('source', ['loyalty', 'membership'])->get();
            $taken = $existing->pluck('pos_order_item_id')->filter()->all();
            $lines = PosOrderItem::query()->where('pos_order_id', $order->id)->orderBy('id')->get()
                ->filter(fn (PosOrderItem $i) => $i->type->isDiscountable() && $i->gross() > 0 && ! in_array($i->id, $taken, true))->values();

            $applied = 0;
            $blocked = null;
            $covered = [];
            foreach ($lines->where('type', ItemType::Service)->where('item_type', 'service') as $line) {
                foreach ($usable as $cm) {
                    /** @var MembershipPlanService|null $inc */
                    $inc = ($included->get($cm->plan_id) ?? collect())->firstWhere('service_id', $line->item_id);
                    if ($inc === null) {
                        continue;
                    }
                    if (Terms::usedOn($cm, $today, $tz, locking: true) >= $plans[$cm->plan_id]->max_uses_per_day) {
                        $blocked ??= ErrorCode::MembershipDailyLimit;

                        continue;
                    }
                    if (Terms::usedInTerm($cm, (int) $line->item_id, $today, $tz, locking: true) + $line->quantity > $inc->allowance()) {
                        $blocked ??= ErrorCode::MembershipQuotaUsed;

                        continue;
                    }
                    $usage = MembershipUsage::query()->create([
                        'customer_membership_id' => $cm->id,
                        'service_id' => $line->item_id,
                        'booking_id' => $order->booking_id,
                        'pos_order_item_id' => $line->id,
                        'type' => 'use',
                        'quantity' => $line->quantity,
                        'used_at' => now(),
                        'actor_type' => $actor->getMorphClass(),
                        'actor_id' => $actor->id,
                    ]);
                    $this->discount($order, $actor, $line, 10000, 'membership_usage', $usage->id, 'membership:included');
                    $covered[] = $line->id;
                    $applied++;
                    break;
                }
            }

            $best = $usable->sortByDesc(fn (CustomerMembership $cm) => $plans[$cm->plan_id]->extras_discount_bp)->first();
            $extrasBp = $best !== null ? $plans[$best->plan_id]->extras_discount_bp : 0;
            if ($best !== null && $extrasBp > 0 && ! $existing->contains(fn (PosOrderDiscount $d) => $d->source === 'membership' && $d->source_ref_type === 'customer_membership')) {
                foreach ($lines->whereNotIn('id', $covered) as $line) {
                    $this->discount($order, $actor, $line, $extrasBp, 'customer_membership', $best->id, 'membership:extras');
                    $applied++;
                }
            }

            if ($applied === 0) {
                throw new AppException($blocked ?? ErrorCode::MembershipNothingToApply);
            }

            return new ApplyResult($this->calculator->recalculate($order), count($covered), $blocked);
        }, attempts: 3);
    }

    private function discount(PosOrder $order, User $actor, PosOrderItem $line, int $bp, string $refType, int $refId, string $reason): void
    {
        PosOrderDiscount::query()->create([
            'pos_order_id' => $order->id,
            'pos_order_item_id' => $line->id,
            'source' => 'membership',
            'source_ref_type' => $refType,
            'source_ref_id' => $refId,
            'calc' => 'percent',
            'value' => $bp,
            'reason' => $reason,
            'applied_by' => $actor->id,
        ]);
    }
}
