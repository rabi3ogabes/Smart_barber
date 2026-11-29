<?php

namespace App\Modules\Analytics\Actions;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Analytics\Support\DateRange;

/**
 * Rebuilds `metrics_daily` for each day of a range (backfill), inside the salon's tenancy.
 */
final class AggregateRange
{
    public function __construct(private readonly AggregateDay $day) {}

    /** @return int rows written */
    public function __invoke(Salon $salon, DateRange $range): int
    {
        return (int) Tenancy::runAs($salon, function () use ($salon, $range) {
            $rows = 0;
            foreach ($range->dates() as $date) {
                $rows += ($this->day)($salon, $date);
            }

            return $rows;
        });
    }
}
