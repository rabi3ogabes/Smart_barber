<?php

namespace App\Modules\Smart\Actions;

use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Smart\Models\CustomerInsight;
use App\Modules\Smart\Models\RebookingReminder;
use App\Modules\Smart\Support\IntervalPredictor;
use Carbon\CarbonImmutable;

/**
 * Nightly (inside the salon's tenancy): every customer's usual gap between completed visits and
 * the date we expect them back. Customers without a usable prediction lose their insight, so
 * nobody is reminded on a stale guess. Reminders nobody acted on for 14 days become "ignored".
 */
final class ComputeCustomerInsights
{
    /** @return array{computed: int, removed: int} */
    public function __invoke(Salon $salon): array
    {
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $now = CarbonImmutable::now();
        $visits = [];
        Booking::query()->where('status', BookingStatus::Completed)
            ->where('starts_at', '>=', $now->subYears(2))
            ->orderBy('id')
            ->select(['id', 'customer_id', 'starts_at'])
            ->chunkById(1000, function ($chunk) use (&$visits, $tz) {
                foreach ($chunk as $b) {
                    $visits[$b->customer_id][] = CarbonImmutable::instance($b->starts_at)->setTimezone($tz)->toDateString();
                }
            });

        $computed = 0;
        $keep = [];
        foreach ($visits as $customerId => $dates) {
            $p = IntervalPredictor::predict($dates);
            if ($p === null) {
                continue;
            }
            CustomerInsight::query()->updateOrCreate(['customer_id' => $customerId], [
                'visits_counted' => $p['visits'],
                'typical_interval_days' => $p['interval'],
                'last_visit_on' => $p['last'],
                'predicted_next_visit_on' => $p['next'],
                'computed_at' => $now,
            ]);
            $keep[] = $customerId;
            $computed++;
        }
        $removed = CustomerInsight::query()->whereNotIn('customer_id', $keep === [] ? [0] : $keep)->delete();

        RebookingReminder::query()->where('outcome', RebookingReminder::PENDING)->where('sent_at', '<', $now->subDays(14))
            ->update(['outcome' => RebookingReminder::IGNORED]);

        return ['computed' => $computed, 'removed' => (int) $removed];
    }
}
