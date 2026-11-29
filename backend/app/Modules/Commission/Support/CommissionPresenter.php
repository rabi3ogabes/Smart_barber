<?php

namespace App\Modules\Commission\Support;

use App\Core\Money\Money;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Commission\Models\BarberCommission;
use App\Modules\Commission\Models\CommissionDeduction;
use App\Modules\Commission\Models\CommissionRule;
use App\Modules\Commission\Models\CommissionStatement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Pos\Models\PosOrderItem;

/**
 * JSON for rules, ledger lines and statements. Amounts are Money arrays in the salon's currency.
 */
final class CommissionPresenter
{
    /** @return array{amount: int, currency: string, formatted: string} */
    public static function money(int $minor, string $currency): array
    {
        return Money::ofMinor($minor, $currency)->toArray();
    }

    /** @return array<string, mixed> */
    public static function rule(CommissionRule $r): array
    {
        $target = match ($r->target_type) {
            'service' => Service::withTrashed()->find($r->target_id),
            'product' => Product::withTrashed()->find($r->target_id),
            'service_category' => ServiceCategory::query()->find($r->target_id),
            'product_category' => ProductCategory::query()->find($r->target_id),
            default => null,
        };

        return [
            'id' => $r->public_id, 'level' => $r->level(),
            'barber' => $r->barber_id === null ? null : ['id' => $r->barber?->public_id, 'name' => $r->barber?->getTranslations('display_name')],
            'applies_to' => $r->applies_to, 'target_type' => $r->target_type,
            'target' => $target === null ? null : ['id' => $target->public_id, 'name' => $target->getTranslations('name')],
            'calc' => $r->calc, 'value' => $r->value, 'tiers' => $r->tiers ?? [],
            'effective_from' => $r->effective_from->format('Y-m-d'), 'effective_to' => $r->effective_to?->format('Y-m-d'), 'is_active' => $r->is_active,
        ];
    }

    /** @return array<string, mixed> */
    public static function statement(CommissionStatement $s, bool $detail = false): array
    {
        $m = fn (int $v) => self::money($v, $s->currency);
        $out = [
            'id' => $s->public_id, 'status' => $s->status, 'locked' => $s->isLocked(),
            'barber' => ['id' => $s->barber?->public_id, 'name' => $s->barber?->getTranslations('display_name')],
            'period' => ['from' => $s->period_start->format('Y-m-d'), 'to' => $s->period_end->format('Y-m-d')],
            'services' => $m($s->services_amount), 'products' => $m($s->products_amount), 'tips' => $m($s->tips_amount),
            'deductions' => $m($s->deductions_amount), 'total' => $m($s->total_amount),
            'approved_at' => $s->approved_at?->toIso8601ZuluString(),
        ];
        if ($detail) {
            $items = PosOrderItem::query()->whereIn('id', $s->lines()->pluck('pos_order_item_id'))->get()->keyBy('id');
            $out['lines'] = $s->lines()->orderBy('occurred_at')->orderBy('id')->get()->map(fn (BarberCommission $c) => self::line($c, $items->get($c->pos_order_item_id), $s->currency))->values()->all();
            $out['deduction_items'] = $s->deductions()->orderBy('id')->get()->map(fn (CommissionDeduction $d) => ['id' => $d->id, 'amount' => $m($d->amount), 'reason' => $d->reason])->values()->all();
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public static function line(BarberCommission $c, ?PosOrderItem $item, string $currency): array
    {
        return [
            'kind' => $c->kind, 'type' => $c->type, 'quantity' => $c->quantity, 'item' => $item?->name,
            'base' => self::money($c->base_amount, $currency), 'commission' => self::money($c->commission_amount, $currency),
            'calc' => $c->calc, 'rate' => $c->rate, 'at' => $c->occurred_at->toIso8601ZuluString(),
        ];
    }
}
