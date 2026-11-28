<?php

namespace App\Modules\Catalog\Pricing;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

/**
 * The single tax rule (ADR-003): tax is computed per line on the amount after discount and rounded
 * half-up to the minor unit. Tax-inclusive amounts have the tax extracted; tax-exclusive amounts
 * have it added. Used by quotes (Catalog) and POS lines (Pos).
 */
final class TaxMath
{
    /**
     * @return array{net: int, tax: int, total: int} minor units
     */
    public static function split(int $amountMinor, int $rateBp, bool $inclusive): array
    {
        if ($inclusive) {
            $tax = BigDecimal::of($amountMinor)->multipliedBy($rateBp)->dividedBy(10000 + $rateBp, 0, RoundingMode::HalfUp)->toInt();

            return ['net' => $amountMinor - $tax, 'tax' => $tax, 'total' => $amountMinor];
        }
        $tax = BigDecimal::of($amountMinor)->multipliedBy($rateBp)->dividedBy(10000, 0, RoundingMode::HalfUp)->toInt();

        return ['net' => $amountMinor, 'tax' => $tax, 'total' => $amountMinor + $tax];
    }

    /** Basis points of an amount, rounded half-up (percent discounts). */
    public static function percent(int $amountMinor, int $bp): int
    {
        return BigDecimal::of($amountMinor)->multipliedBy($bp)->dividedBy(10000, 0, RoundingMode::HalfUp)->toInt();
    }
}
