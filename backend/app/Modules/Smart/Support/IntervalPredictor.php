<?php

namespace App\Modules\Smart\Support;

use Carbon\CarbonImmutable;

/**
 * The customer's usual gap between visits: the median of the gaps between their last visits
 * (up to 6 visits, so up to 5 gaps). Needs at least 2 visits on different days. Pure, so the
 * arithmetic is unit-tested on its own.
 */
final class IntervalPredictor
{
    public const MAX_VISITS = 6;

    public const MIN_VISITS = 2;

    /** Shortest and longest gap we will predict with (days); outside that we don't guess. */
    public const MIN_DAYS = 7;

    public const MAX_DAYS = 120;

    /**
     * @param  list<string>  $visitDates  local dates `Y-m-d`, any order, may repeat
     * @return array{interval: int, visits: int, last: string, next: string}|null
     */
    public static function predict(array $visitDates): ?array
    {
        $dates = array_values(array_unique($visitDates));
        rsort($dates);
        $dates = array_slice($dates, 0, self::MAX_VISITS);
        if (count($dates) < self::MIN_VISITS) {
            return null;
        }
        $gaps = [];
        for ($i = 0; $i < count($dates) - 1; $i++) {
            $gaps[] = (int) CarbonImmutable::parse($dates[$i + 1])->diffInDays(CarbonImmutable::parse($dates[$i]));
        }
        sort($gaps);
        $n = count($gaps);
        $median = $n % 2 === 1 ? $gaps[intdiv($n, 2)] : (int) round(($gaps[$n / 2 - 1] + $gaps[$n / 2]) / 2);
        if ($median < self::MIN_DAYS || $median > self::MAX_DAYS) {
            return null;
        }

        return [
            'interval' => $median,
            'visits' => count($dates),
            'last' => $dates[0],
            'next' => CarbonImmutable::parse($dates[0])->addDays($median)->toDateString(),
        ];
    }
}
