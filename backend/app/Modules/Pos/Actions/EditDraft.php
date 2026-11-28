<?php

namespace App\Modules\Pos\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Customer\Models\Customer;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Events\PosDiscountRemoved;
use App\Modules\Pos\Events\PosOrderVoided;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Small edits to a draft: remove a line, change a product quantity or a line's barber, set the
 * customer, remove a discount, void the draft. Every edit re-prices the order.
 */
final class EditDraft
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function removeItem(PosOrder $order, PosOrderItem $item): PosOrder
    {
        return $this->edit($order, function (PosOrder $o) use ($item) {
            $this->own($o, $item->pos_order_id);
            foreach (PosOrderDiscount::query()->where('pos_order_item_id', $item->id)->get() as $d) {
                $snapshot = ['id' => $d->id, 'source' => $d->source, 'source_ref_type' => $d->source_ref_type, 'source_ref_id' => $d->source_ref_id, 'pos_order_item_id' => $d->pos_order_item_id];
                $d->delete();
                event(new PosDiscountRemoved($o, $snapshot));
            }
            $item->delete();
        });
    }

    public function updateItem(PosOrder $order, PosOrderItem $item, ?int $quantity, ?Barber $barber, bool $setBarber): PosOrder
    {
        return $this->edit($order, function (PosOrder $o) use ($item, $quantity, $barber, $setBarber) {
            $this->own($o, $item->pos_order_id);
            if ($quantity !== null && $item->type === ItemType::Product) {
                $item->quantity = max(1, min($quantity, 99));
            }
            if ($setBarber) {
                if ($barber !== null && ! $barber->branches()->whereKey($o->branch_id)->exists()) {
                    throw new AppException(ErrorCode::BarberNotEligible);
                }
                $item->barber_id = $barber?->id;
            }
            $item->save();
        });
    }

    public function setCustomer(PosOrder $order, ?Customer $customer): PosOrder
    {
        return $this->edit($order, function (PosOrder $o) use ($customer) {
            $o->customer_id = $customer?->id;
            $o->save();
            // A balance-due line, and loyalty or membership discounts, belong to the previous customer.
            PosOrderItem::query()->where('pos_order_id', $o->id)->where('type', ItemType::Due->value)->get()->each->delete();
            foreach (PosOrderDiscount::query()->where('pos_order_id', $o->id)->whereIn('source', ['loyalty', 'membership'])->get() as $d) {
                $snapshot = ['id' => $d->id, 'source' => $d->source, 'source_ref_type' => $d->source_ref_type, 'source_ref_id' => $d->source_ref_id, 'pos_order_item_id' => $d->pos_order_item_id];
                $d->delete();
                event(new PosDiscountRemoved($o, $snapshot));
            }
        });
    }

    public function removeDiscount(PosOrder $order, PosOrderDiscount $discount): PosOrder
    {
        return $this->edit($order, function (PosOrder $o) use ($discount) {
            $this->own($o, $discount->pos_order_id);
            $snapshot = ['id' => $discount->id, 'source' => $discount->source, 'source_ref_type' => $discount->source_ref_type, 'source_ref_id' => $discount->source_ref_id, 'pos_order_item_id' => $discount->pos_order_item_id];
            $discount->delete();
            event(new PosDiscountRemoved($o, $snapshot));
        });
    }

    public function void(PosOrder $order, Model $actor, ?string $reason): PosOrder
    {
        return DB::transaction(function () use ($order, $reason) {
            $locked = OrderLock::draft($order);
            if ($locked->paid_amount > 0) {
                throw new AppException(ErrorCode::PosOrderNotDraft); // money already received online
            }
            $locked->forceFill(['status' => OrderStatus::Void, 'notes' => $reason ?? $locked->notes])->save();
            event(new PosOrderVoided($locked));

            return $locked;
        });
    }

    /**
     * @param  callable(PosOrder): void  $change
     */
    private function edit(PosOrder $order, callable $change): PosOrder
    {
        return DB::transaction(function () use ($order, $change) {
            $locked = OrderLock::draft($order);
            $change($locked);

            return $this->calculator->recalculate($locked);
        });
    }

    private function own(PosOrder $order, int $orderId): void
    {
        if ($order->id !== $orderId) {
            throw new AppException(ErrorCode::NotFound);
        }
    }
}
