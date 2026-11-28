<?php

namespace App\Modules\Smart\Actions;

use App\Core\Tenancy\Models\Salon;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Models\CustomerInsight;
use App\Modules\Smart\Models\RebookingReminder;
use App\Modules\Smart\Support\RebookingSettings;
use Carbon\CarbonImmutable;

/** "Remind me later": no reminder until the snooze ends; then one more. */
final class SnoozeRebooking
{
    public function __invoke(Salon $salon, Customer $customer, ?int $days = null): ?CustomerInsight
    {
        $insight = CustomerInsight::query()->where('customer_id', $customer->id)->first();
        if ($insight === null) {
            return null;
        }
        $days ??= RebookingSettings::for($salon)['snooze_days'];
        $until = CarbonImmutable::now($salon->timezone ?: 'Asia/Qatar')->addDays($days)->toDateString();
        $insight->forceFill(['snoozed_until' => $until])->save();
        RebookingReminder::query()->where('customer_id', $customer->id)->where('outcome', RebookingReminder::PENDING)
            ->update(['outcome' => RebookingReminder::SNOOZED, 'snoozed_until' => $until]);

        return $insight;
    }
}
