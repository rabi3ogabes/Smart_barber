<?php

namespace App\Modules\Commission\Support;

use App\Modules\Commission\Models\CommissionRule;
use Illuminate\Support\Collection;

/**
 * Picks the commission rule for one line (ADR-018). Most specific wins:
 *
 * 1. this barber + this service/product
 * 2. this barber + its category
 * 3. this barber, everything of that kind
 * 4. everyone + this service/product
 * 5. everyone + its category
 * 6. everyone, everything of that kind (the salon default)
 *
 * Only active rules in effect on the sale's local date count. Within a level, the rule that took
 * effect most recently wins (then the newest). No rule → no commission for that line.
 */
final class RuleResolver
{
    /** @var Collection<int, CommissionRule>|null */
    private ?Collection $rules = null;

    /**
     * @param  string  $kind  service | product
     * @param  string|null  $targetType  service | product (null for add-ons, which only match levels 3 and 6)
     */
    public function resolve(int $barberId, string $kind, ?string $targetType, ?int $targetId, ?int $categoryId, string $date): ?CommissionRule
    {
        $this->rules ??= CommissionRule::query()->where('is_active', true)->get();

        return $this->rules
            ->filter(fn (CommissionRule $r) => $r->applies_to === $kind
                && ($r->barber_id === null || $r->barber_id === $barberId)
                && $r->effective_from->format('Y-m-d') <= $date
                && ($r->effective_to === null || $r->effective_to->format('Y-m-d') >= $date)
                && match (true) {
                    $r->target_type === null => true,
                    str_ends_with($r->target_type, '_category') => $categoryId !== null && $r->target_id === $categoryId,
                    default => $targetType !== null && $r->target_type === $targetType && $r->target_id === $targetId,
                })
            ->sortBy([
                fn (CommissionRule $a, CommissionRule $b) => $a->level() <=> $b->level(),
                fn (CommissionRule $a, CommissionRule $b) => $b->effective_from <=> $a->effective_from,
                fn (CommissionRule $a, CommissionRule $b) => $b->id <=> $a->id,
            ])
            ->first();
    }

    /**
     * The rate that applies once the barber's month-to-date sales of this kind (including this
     * line) reach a tier: the whole line is paid at the rate reached.
     *
     * @return int the rule's value or its tier's value
     */
    public static function rate(CommissionRule $rule, int $monthToDateIncludingLine): int
    {
        $value = $rule->value;
        foreach (collect($rule->tiers ?? [])->sortBy('from_amount') as $tier) {
            if ($monthToDateIncludingLine >= (int) $tier['from_amount']) {
                $value = (int) $tier['value'];
            }
        }

        return $value;
    }

    public static function amount(string $calc, int $rate, int $base, int $quantity): int
    {
        return $calc === CommissionRule::FIXED ? $rate * $quantity : intdiv($base * $rate + 5000, 10000); // basis points, half-up
    }
}
