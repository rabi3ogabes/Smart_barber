<?php

namespace App\Modules\Pos\Actions;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use App\Modules\Pos\Support\PosSettings;
use Illuminate\Support\Facades\DB;

/**
 * A manual discount on the order or one line: fixed (minor units) or percent (basis points), with a
 * reason. If the order's discounts then exceed the salon threshold (default 20 % of the discountable
 * amount), the user needs `pos.discount.above_threshold` in the branch, or the whole change is
 * rolled back with DISCOUNT_APPROVAL_REQUIRED. The approver is recorded.
 */
final class ApplyDiscount
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    /**
     * @param  'fixed'|'percent'  $calc
     */
    public function __invoke(PosOrder $order, User $actor, string $calc, int $value, string $reason, ?PosOrderItem $item = null): PosOrder
    {
        if ($value <= 0 || ($calc === 'percent' && $value > 10000)) {
            throw new AppException(ErrorCode::DiscountInvalid);
        }

        return DB::transaction(function () use ($order, $actor, $calc, $value, $reason, $item) {
            $order = OrderLock::draft($order);
            if ($item !== null && ($item->pos_order_id !== $order->id || ! $item->type->isDiscountable())) {
                throw new AppException(ErrorCode::DiscountInvalid);
            }
            $mayExceed = Access::allowsInBranches($actor, 'pos.discount.above_threshold', [$order->branch_id]);
            $discount = PosOrderDiscount::query()->create([
                'pos_order_id' => $order->id,
                'pos_order_item_id' => $item?->id,
                'source' => 'manual',
                'calc' => $calc,
                'value' => $value,
                'reason' => $reason,
                'applied_by' => $actor->id,
            ]);
            $this->calculator->recalculate($order);

            if ($discount->refresh()->amount === 0) {
                throw new AppException(ErrorCode::DiscountInvalid);
            }
            $base = (int) PosOrderItem::query()->where('pos_order_id', $order->id)->get()
                ->filter(fn (PosOrderItem $i) => $i->type->isDiscountable())->sum(fn (PosOrderItem $i) => $i->gross());
            $threshold = PosSettings::discountThresholdBp(Salon::query()->findOrFail($order->salon_id));
            $above = $base > 0 && $order->discount_amount * 10000 > $threshold * $base;
            if ($above && ! $mayExceed) {
                throw new AppException(ErrorCode::DiscountApprovalRequired, data: ['threshold_bp' => $threshold]);
            }
            if ($above) {
                $discount->forceFill(['approved_by' => $actor->id])->save();
            }

            return $order;
        });
    }
}
