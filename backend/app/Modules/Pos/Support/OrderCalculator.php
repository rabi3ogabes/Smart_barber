<?php

namespace App\Modules\Pos\Support;

use App\Core\Tenancy\Models\Salon;
use App\Modules\Catalog\Pricing\TaxMath;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use LogicException;

/**
 * Recomputes a DRAFT order from its lines and discounts (the only place POS totals are computed):
 *
 * 1. gross per line = unit price × quantity;
 * 2. line discounts (fixed, capped at the line; or percent of the line, half-up);
 * 3. order discounts on what is left of the discountable lines (services, add-ons, products),
 *    allocated across them in proportion, leftover minor units to the first lines;
 * 4. tax per line on the amount after discount via TaxMath (inclusive or added), half-up;
 * 5. tips and balance-due lines are never discounted or taxed; membership lines are taxed, not discounted.
 *
 * Totals: subtotal = gross of non-tip lines; total = Σ line totals (tips included).
 */
final class OrderCalculator
{
    public function recalculate(PosOrder $order): PosOrder
    {
        if ($order->status !== OrderStatus::Draft) {
            throw new LogicException('Only draft orders are recalculated.');
        }
        $salon = Salon::query()->findOrFail($order->salon_id);
        $inclusive = (bool) $salon->prices_include_tax;
        $items = $order->items()->get();
        $discounts = $order->discounts()->get();

        $lineDiscount = [];
        foreach ($items as $item) {
            $lineDiscount[$item->id] = 0;
        }
        foreach ($discounts->whereNotNull('pos_order_item_id') as $d) {
            /** @var PosOrderItem|null $item */
            $item = $items->firstWhere('id', $d->pos_order_item_id);
            if ($item === null || ! $item->type->isDiscountable()) {
                continue;
            }
            $room = $item->gross() - $lineDiscount[$item->id];
            $amount = min($room, $this->resolve($d, $item->gross()));
            $lineDiscount[$item->id] += $amount;
            $this->store($d, $amount);
        }

        $discountable = $items->filter(fn (PosOrderItem $i) => $i->type->isDiscountable())->values();
        foreach ($discounts->whereNull('pos_order_item_id') as $d) {
            $remaining = $discountable->mapWithKeys(fn (PosOrderItem $i) => [$i->id => $i->gross() - $lineDiscount[$i->id]]);
            $base = (int) $remaining->sum();
            $amount = min($base, $this->resolve($d, $base));
            $this->store($d, $amount);
            foreach ($this->allocate($amount, $remaining->all()) as $itemId => $share) {
                $lineDiscount[$itemId] += $share;
            }
        }

        $subtotal = $discount = $tax = $tip = $total = 0;
        foreach ($items as $item) {
            $gross = $item->gross();
            $disc = $lineDiscount[$item->id];
            $taxable = $item->type->isTaxable();
            $split = TaxMath::split($gross - $disc, $taxable ? $item->tax_rate_bp : 0, $inclusive);
            $item->forceFill(['discount_amount' => $disc, 'tax_amount' => $split['tax'], 'line_total' => $split['total']]);
            if ($item->isDirty()) {
                $item->save();
            }
            if ($item->type === ItemType::Tip) {
                $tip += $split['total'];
            } else {
                $subtotal += $gross;
            }
            $discount += $disc;
            $tax += $split['tax'];
            $total += $split['total'];
        }

        $order->forceFill([
            'subtotal_amount' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'tip_amount' => $tip,
            'total_amount' => $total,
        ])->save();

        return $order;
    }

    /** What a discount takes from [base] before capping. */
    public function resolve(PosOrderDiscount $d, int $base): int
    {
        return max(0, $d->calc === 'percent' ? TaxMath::percent($base, $d->value) : $d->value);
    }

    /**
     * Splits [amount] across [weights] (id => weight) in proportion; the leftover minor units go to the
     * first ids so the parts always add up exactly.
     *
     * @param  array<int, int>  $weights
     * @return array<int, int>
     */
    public function allocate(int $amount, array $weights): array
    {
        $total = array_sum($weights);
        if ($amount <= 0 || $total <= 0) {
            return array_map(fn () => 0, $weights);
        }
        $parts = [];
        $given = 0;
        foreach ($weights as $id => $w) {
            $parts[$id] = intdiv($amount * $w, $total);
            $given += $parts[$id];
        }
        foreach (array_keys($weights) as $id) {
            if ($given >= $amount) {
                break;
            }
            if ($parts[$id] < $weights[$id]) {
                $parts[$id]++;
                $given++;
            }
        }

        return $parts;
    }

    private function store(PosOrderDiscount $d, int $amount): void
    {
        if ($d->amount !== $amount) {
            $d->forceFill(['amount' => $amount])->save();
        }
    }
}
