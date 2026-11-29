<?php

namespace App\Modules\Commission\Actions;

use App\Core\Features\Feature;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Catalog\Models\Service;
use App\Modules\Commission\Models\BarberCommission;
use App\Modules\Commission\Models\CommissionRule;
use App\Modules\Commission\Support\RuleResolver;
use App\Modules\Inventory\Models\Product;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use Carbon\CarbonImmutable;

/**
 * Writes the commission ledger (ADR-018), inside the checkout or refund transaction:
 * - on checkout, one `earn` per line with a barber — services and add-ons, products, tips — at the
 *   rule that applies on the sale's local date (RuleResolver), on the line before tax;
 * - tips go to the barber at `commission.tips_share_bp` (default 100%);
 * - on a refund, a `reverse` for the refunded units, so earn + reversals always equal the
 *   commission on what was finally kept.
 * Only for salons with the commission feature.
 */
final class CommissionLedger
{
    public const DEFAULT_TIPS_SHARE_BP = 10000;

    public function earn(PosOrder $order): int
    {
        $salon = Salon::query()->findOrFail($order->salon_id);
        if (! Feature::enabled($salon, Feature::COMMISSION)) {
            return 0;
        }
        $at = CarbonImmutable::parse($order->completed_at ?? now());
        $date = $at->setTimezone($salon->timezone ?: 'Asia/Qatar')->toDateString();
        $resolver = new RuleResolver;
        $tipsShare = (int) Settings::get($salon, 'commission.tips_share_bp', self::DEFAULT_TIPS_SHARE_BP);
        $written = 0;

        foreach ($order->items()->whereNotNull('barber_id')->orderBy('id')->get() as $item) {
            if (BarberCommission::query()->where('pos_order_item_id', $item->id)->where('type', BarberCommission::EARN)->exists()) {
                continue; // once per line
            }
            $base = $item->line_total - $item->tax_amount;
            $row = ['kind' => null, 'rule_id' => null, 'calc' => null, 'rate' => null, 'commission_amount' => 0];
            if ($item->type === ItemType::Tip) {
                $row = ['kind' => 'tip', 'rule_id' => null, 'calc' => CommissionRule::PERCENT, 'rate' => $tipsShare, 'commission_amount' => RuleResolver::amount(CommissionRule::PERCENT, $tipsShare, $base, $item->quantity)];
            } elseif (in_array($item->type, [ItemType::Service, ItemType::Addon, ItemType::Product], true)) {
                $kind = $item->type === ItemType::Product ? CommissionRule::PRODUCT : CommissionRule::SERVICE;
                [$targetType, $categoryId] = $this->target($item);
                $rule = $resolver->resolve((int) $item->barber_id, $kind, $targetType, $item->item_id, $categoryId, $date);
                if ($rule === null) {
                    continue;
                }
                $rate = RuleResolver::rate($rule, $this->monthToDate((int) $item->barber_id, $kind, $at, $salon) + $base);
                $row = ['kind' => $kind, 'rule_id' => $rule->id, 'calc' => $rule->calc, 'rate' => $rate, 'commission_amount' => RuleResolver::amount($rule->calc, $rate, $base, $item->quantity)];
            } else {
                continue; // memberships and balance-due lines earn nothing
            }
            BarberCommission::query()->create($row + [
                'barber_id' => $item->barber_id, 'branch_id' => $order->branch_id, 'pos_order_id' => $order->id, 'pos_order_item_id' => $item->id,
                'type' => BarberCommission::EARN, 'quantity' => $item->quantity, 'base_amount' => $base, 'occurred_at' => $at,
            ]);
            $written++;
        }

        return $written;
    }

    /**
     * Reverses the refunded units of each line, keeping the running totals exact across partial
     * refunds (the last refund takes the remainder).
     *
     * @param  list<array{item: PosOrderItem, quantity: int}>  $parts
     */
    public function reverse(PosOrder $order, array $parts): int
    {
        $written = 0;
        foreach ($parts as $p) {
            $item = PosOrderItem::query()->findOrFail($p['item']->id); // refunded_quantity already includes this refund
            $earn = BarberCommission::query()->where('pos_order_item_id', $item->id)->where('type', BarberCommission::EARN)->first();
            if ($earn === null || $earn->quantity < 1) {
                continue;
            }
            $already = BarberCommission::query()->where('reverses_id', $earn->id);
            $doneCommission = (int) -(clone $already)->sum('commission_amount');
            $doneBase = (int) -(clone $already)->sum('base_amount');
            $share = fn (int $total) => intdiv($total * $item->refunded_quantity, $earn->quantity);
            BarberCommission::query()->create([
                'barber_id' => $earn->barber_id, 'branch_id' => $earn->branch_id, 'pos_order_id' => $earn->pos_order_id, 'pos_order_item_id' => $item->id,
                'rule_id' => $earn->rule_id, 'kind' => $earn->kind, 'type' => BarberCommission::REVERSE, 'quantity' => -$p['quantity'],
                'base_amount' => -($share($earn->base_amount) - $doneBase), 'calc' => $earn->calc, 'rate' => $earn->rate,
                'commission_amount' => -($share($earn->commission_amount) - $doneCommission), 'reverses_id' => $earn->id, 'occurred_at' => now(),
            ]);
            $written++;
        }

        return $written;
    }

    /**
     * The barber's sales of this kind (net of reversals) earlier in the sale's local month.
     */
    private function monthToDate(int $barberId, string $kind, CarbonImmutable $at, Salon $salon): int
    {
        $start = $at->setTimezone($salon->timezone ?: 'Asia/Qatar')->startOfMonth()->utc();

        return (int) BarberCommission::query()->where('barber_id', $barberId)->where('kind', $kind)
            ->where('occurred_at', '>=', $start)->where('occurred_at', '<=', $at)->sum('base_amount');
    }

    /** @return array{0: string|null, 1: int|null} target type for item rules, and the category */
    private function target(PosOrderItem $item): array
    {
        return match ($item->type) {
            ItemType::Service => ['service', Service::withTrashed()->whereKey($item->item_id)->value('category_id')],
            ItemType::Product => ['product', Product::withTrashed()->whereKey($item->item_id)->value('category_id')],
            default => [null, null], // add-ons: the barber's or the salon's general service rule
        };
    }
}
