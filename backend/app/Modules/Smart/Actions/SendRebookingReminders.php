<?php

namespace App\Modules\Smart\Actions;

use App\Core\Contracts\NotificationChannel;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Smart\Models\CustomerInsight;
use App\Modules\Smart\Models\RebookingReminder;
use App\Modules\Smart\Support\RebookingSettings;
use Carbon\CarbonImmutable;

/**
 * Hourly (inside the salon's tenancy): one "time for your next cut?" reminder per predicted date,
 * sent [offset] days before it. Never during quiet hours, never to customers who turned reminders
 * off or already have a booking coming, and at most once per [cap] days — except a reminder the
 * customer asked for with "Remind me later", which is sent once the snooze ends.
 */
final class SendRebookingReminders
{
    public function __construct(private readonly NotificationChannel $channel) {}

    public function __invoke(Salon $salon): int
    {
        $s = RebookingSettings::for($salon);
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $now = CarbonImmutable::now();
        $local = $now->setTimezone($tz);
        if (RebookingSettings::isQuiet($local->format('H:i'), $s['quiet_start'], $s['quiet_end'])) {
            return 0;
        }
        $today = $local->toDateString();

        $due = CustomerInsight::query()->with('customer.account')
            ->where('predicted_next_visit_on', '<=', $local->addDays($s['offset_days'])->toDateString())
            ->where('predicted_next_visit_on', '>=', $local->subDays($s['late_days'])->toDateString())
            ->where(fn ($q) => $q->whereNull('snoozed_until')->orWhere('snoozed_until', '<=', $today))
            ->get();

        $sent = 0;
        foreach ($due as $insight) {
            $customer = $insight->customer;
            $account = $customer?->account;
            if ($customer === null || $account === null || ! $account->notificationPreferences()['reminders']) {
                continue; // no app to remind in, or the customer turned reminders off
            }
            $askedLater = $insight->snoozed_until !== null;
            if (! $askedLater) {
                $already = RebookingReminder::query()->where('customer_id', $customer->id)->whereDate('predicted_for', $insight->predicted_next_visit_on)->exists();
                $capped = $insight->last_reminded_at !== null && $insight->last_reminded_at->greaterThan($now->subDays($s['cap_days']));
                if ($already || $capped) {
                    continue;
                }
            }
            $upcoming = Booking::query()->where('customer_id', $customer->id)->whereIn('status', BookingStatus::ACTIVE)->where('starts_at', '>=', $now)->exists();
            if ($upcoming) {
                continue;
            }

            RebookingReminder::query()->create([
                'customer_id' => $customer->id,
                'predicted_for' => $insight->predicted_next_visit_on,
                'sent_at' => $now,
                'outcome' => RebookingReminder::PENDING,
            ]);
            $insight->forceFill(['last_reminded_at' => $now, 'snoozed_until' => null])->save();
            $this->channel->notify($customer, 'smart.rebooking_due', [
                'salon' => $salon->slug,
                'predicted_for' => $insight->predicted_next_visit_on->toDateString(),
                'interval_days' => $insight->typical_interval_days,
                'link' => "smartbarber://rebook?salon={$salon->slug}",
                'actions' => ['book_now', 'remind_later'],
            ]);
            $sent++;
        }

        return $sent;
    }
}
