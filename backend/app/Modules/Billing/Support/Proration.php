<?php

namespace App\Modules\Billing\Support;

use Carbon\CarbonInterface;

/**
 * Proration in whole UTC days (ADR-019), integer minor units only (rule 3). Changing price P_old
 * to P_new at day d of a D-day period with R = D − d days left:
 *
 *   unused credit = round(P_old × R / D)     new charge = round(P_new × R / D)     net = new − unused
 *
 * Rounding is half-up on the exact integer ratio, so it never drifts with floats. A positive net is
 * invoiced now; a negative net becomes account credit for the next invoice.
 */
final class Proration
{
    /**
     * @return array{period_days: int, remaining_days: int, unused: int, charge: int, net: int}
     */
    public static function change(int $oldPrice, int $newPrice, CarbonInterface $periodStart, CarbonInterface $periodEnd, CarbonInterface $at): array
    {
        $days = self::days($periodStart, $periodEnd);
        $remaining = max(0, min($days, self::days($at, $periodEnd)));
        $unused = self::share($oldPrice, $remaining, $days);
        $charge = self::share($newPrice, $remaining, $days);

        return ['period_days' => $days, 'remaining_days' => $remaining, 'unused' => $unused, 'charge' => $charge, 'net' => $charge - $unused];
    }

    /** round(amount × part / whole), half-up, for non-negative amounts. */
    public static function share(int $amount, int $part, int $whole): int
    {
        if ($whole <= 0 || $part <= 0 || $amount === 0) {
            return 0;
        }

        return intdiv($amount * $part * 2 + $whole, $whole * 2);
    }

    /** Whole UTC days between two instants' calendar dates. */
    public static function days(CarbonInterface $from, CarbonInterface $to): int
    {
        $a = $from->copy()->utc()->startOfDay();
        $b = $to->copy()->utc()->startOfDay();

        return $a->greaterThanOrEqualTo($b) ? 0 : (int) $a->diffInDays($b);
    }
}
