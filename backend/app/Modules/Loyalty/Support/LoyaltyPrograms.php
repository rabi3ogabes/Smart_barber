<?php

namespace App\Modules\Loyalty\Support;

use App\Core\Features\Feature;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use Illuminate\Support\Collection;

/**
 * Which programs apply where, and which sale lines count toward them.
 */
final class LoyaltyPrograms
{
    public static function enabled(int $salonId): bool
    {
        return Feature::enabled($salonId, Feature::LOYALTY);
    }

    /**
     * Programs running now at the branch (current tenant), optionally of one type.
     *
     * @return Collection<int, LoyaltyProgram>
     */
    public static function at(int $branchId, ?string $type = null): Collection
    {
        return LoyaltyProgram::query()->where('is_active', true)->when($type, fn ($q) => $q->where('type', $type))->orderBy('id')->get()
            ->filter(fn (LoyaltyProgram $p) => $p->appliesAt($branchId))->values();
    }

    /**
     * The lines a customer earns on: services, add-ons and products (never tips, dues or memberships).
     * `line_total` is what was actually charged, so lines paid with points, a reward or a membership
     * earn nothing for the part they did not pay.
     *
     * @return Collection<int, PosOrderItem>
     */
    public static function earnableLines(PosOrder $order): Collection
    {
        return $order->items()->get()->filter(fn (PosOrderItem $i) => $i->type->isDiscountable())->values();
    }

    /** Units of a line that were not refunded, as a share of its total (per-unit split, like refunds). */
    public static function remainingTotal(PosOrderItem $item): int
    {
        if ($item->quantity <= 0) {
            return 0;
        }

        return intdiv($item->line_total * ($item->quantity - $item->refunded_quantity), $item->quantity);
    }

    /** Punches a line gives: one per eligible, charged service unit. */
    public static function punchesFor(PosOrderItem $item, PunchCardRules $rules, bool $remainingOnly = false): int
    {
        if ($item->type !== ItemType::Service || $item->line_total <= 0) {
            return 0;
        }
        $eligible = $item->item_type === 'service' ? $rules->eligible($item->item_id) : $rules->eligibleServiceIds === [];

        return $eligible ? ($remainingOnly ? $item->quantity - $item->refunded_quantity : $item->quantity) : 0;
    }
}
