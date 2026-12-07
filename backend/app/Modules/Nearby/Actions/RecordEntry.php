<?php

namespace App\Modules\Nearby\Actions;

use App\Core\Features\Feature;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Nearby\Models\NearbyConsent;
use App\Modules\Nearby\Models\NearbyEvent;
use App\Modules\Nearby\Models\NearbySettings;
use App\Modules\Nearby\Models\NearbyZone;
use App\Modules\Nearby\Support\NearbyLimits;
use App\Modules\Notification\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The decision engine for "the customer's phone entered a branch zone". The app only reports the
 * entry; the server decides — consent, hours, recent visit or booking, cooldown and the daily and
 * weekly caps (the salon's, never above the platform's). Every entry is logged with its decision.
 * Idempotent on the app's event id; serialised per customer (the consent row is locked), so two
 * entries at once can never both pass a cap.
 */
final class RecordEntry
{
    /** How far outside the radius a reported position may be (GPS drift) before it is ignored. */
    public const DRIFT_M = 300;

    public function __construct(private readonly NotificationService $notifications) {}

    public function __invoke(Customer $customer, NearbyZone $zone, string $clientEventId, ?float $lat = null, ?float $lng = null): NearbyEvent
    {
        $existing = NearbyEvent::query()->where('customer_id', $customer->id)->where('client_event_id', $clientEventId)->first();
        if ($existing !== null) {
            return $existing;
        }

        $event = DB::transaction(function () use ($customer, $zone, $clientEventId, $lat, $lng) {
            $consent = NearbyConsent::query()->where('customer_id', $customer->id)->lockForUpdate()->first();
            $again = NearbyEvent::query()->where('customer_id', $customer->id)->where('client_event_id', $clientEventId)->first();
            if ($again !== null) {
                return $again;
            }
            $reason = $this->reason($customer, $zone, $consent, $lat, $lng);

            return NearbyEvent::query()->create([
                'customer_id' => $customer->id,
                'zone_id' => $zone->id,
                'branch_id' => $zone->branch_id,
                'client_event_id' => $clientEventId,
                'decision' => $reason === null ? NearbyEvent::SENT : NearbyEvent::SKIPPED,
                'reason' => $reason,
                'entered_at' => now(),
            ]);
        }, attempts: 3);

        if ($event->wasRecentlyCreated && $event->decision === NearbyEvent::SENT) {
            $locale = in_array($customer->locale, ['ar', 'en'], true) ? $customer->locale : 'ar';
            $logs = $this->notifications->send($customer, 'nearby.welcome', [
                'title' => $zone->text('title', $locale),
                'body' => $zone->text('body', $locale),
                'branch' => $zone->branch->public_id ?? '',
                'event' => (string) $event->id,
                'dedupe' => 'nearby:'.$event->id,
            ]);
            $first = $logs[0] ?? null;
            if ($first !== null) {
                $event->forceFill(['notification_log_id' => $first->id])->save();
            }
        }

        return $event;
    }

    /** Null when the alert may go out; otherwise why it was skipped. */
    private function reason(Customer $customer, NearbyZone $zone, ?NearbyConsent $consent, ?float $lat, ?float $lng): ?string
    {
        $settings = NearbySettings::current();
        if (! Feature::enabled((int) Tenancy::id(), Feature::NEARBY_ALERTS) || ! $settings->enabled || ! $zone->is_active) {
            return 'disabled';
        }
        if ($consent === null || ! $consent->granted) {
            return 'no_consent';
        }
        $caps = NearbyLimits::platform();
        if ($lat !== null && $lng !== null
            && NearbyLimits::distanceM($lat, $lng, (float) $zone->lat, (float) $zone->lng) > min($zone->radius_m, $caps['max_radius_m']) + self::DRIFT_M) {
            return 'outside_zone';
        }
        $tz = $zone->branch->timezone ?? 'Asia/Qatar';
        $local = now($tz);
        $time = $local->format('H:i:s');
        if ($time < $zone->active_from || $time > $zone->active_until) {
            return 'quiet_hours';
        }
        if ($settings->skip_if_booked_today && Booking::query()->where('customer_id', $customer->id)
            ->whereBetween('starts_at', [$local->copy()->startOfDay()->utc(), $local->copy()->endOfDay()->utc()])
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::NoShow->value])->exists()) {
            return 'booked_today';
        }
        if ($settings->skip_if_visited_days > 0 && $customer->last_visit_at !== null
            && Carbon::parse($customer->last_visit_at)->gt(now()->subDays($settings->skip_if_visited_days))) {
            return 'recent_visit';
        }
        $sent = NearbyEvent::query()->where('customer_id', $customer->id)->where('decision', NearbyEvent::SENT);
        $gap = max($settings->min_gap_hours, $caps['min_gap_hours']);
        if ((clone $sent)->where('entered_at', '>', now()->subHours($gap))->exists()) {
            return 'cooldown';
        }
        if ((clone $sent)->where('entered_at', '>=', $local->copy()->startOfDay()->utc())->count() >= min($settings->max_per_day, $caps['max_per_day'])) {
            return 'daily_cap';
        }
        if ((clone $sent)->where('entered_at', '>', now()->subDays(7))->count() >= min($settings->max_per_week, $caps['max_per_week'])) {
            return 'weekly_cap';
        }

        return null;
    }
}
