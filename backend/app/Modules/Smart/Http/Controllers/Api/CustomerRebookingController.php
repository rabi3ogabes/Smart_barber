<?php

namespace App\Modules\Smart\Http\Controllers\Api;

use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Smart\Actions\SnoozeRebooking;
use App\Modules\Smart\Models\CustomerInsight;
use App\Modules\Smart\Support\CustomerContext;
use App\Modules\Smart\Support\RebookingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Time for your next cut?" for the customer app (feature `rebooking`): my usual gap, the date we
 * expect me back, whether a reminder is due now, and "Remind me later".
 *
 * @group Customer rebooking
 */
final class CustomerRebookingController
{
    public function show(Request $request): JsonResponse
    {
        return CustomerContext::run($request, Feature::REBOOKING, function (Salon $salon, ?Customer $customer) {
            $insight = $customer === null ? null : CustomerInsight::query()->where('customer_id', $customer->id)->first();

            return ApiResponse::success($insight === null ? null : self::present($salon, $customer, $insight));
        });
    }

    public function snooze(Request $request, SnoozeRebooking $snooze): JsonResponse
    {
        $data = $request->validate(['days' => ['nullable', 'integer', 'in:3,7,14,30']]);

        return CustomerContext::run($request, Feature::REBOOKING, function (Salon $salon, ?Customer $customer) use ($snooze, $data) {
            $insight = $customer === null ? null : $snooze($salon, $customer, isset($data['days']) ? (int) $data['days'] : null);

            return ApiResponse::success($insight === null ? null : self::present($salon, $customer, $insight));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private static function present(Salon $salon, ?Customer $customer, CustomerInsight $i): array
    {
        $s = RebookingSettings::for($salon);
        $today = CarbonImmutable::now($salon->timezone ?: 'Asia/Qatar')->startOfDay();
        $upcoming = $customer !== null && Booking::query()->where('customer_id', $customer->id)->whereIn('status', BookingStatus::ACTIVE)->where('starts_at', '>=', now())->exists();
        $snoozed = $i->snoozed_until !== null && $i->snoozed_until->greaterThan($today);
        $predicted = CarbonImmutable::parse($i->predicted_next_visit_on->toDateString(), $today->timezone);

        return [
            'typical_interval_days' => $i->typical_interval_days,
            'visits_counted' => $i->visits_counted,
            'last_visit_on' => $i->last_visit_on->toDateString(),
            'predicted_next_visit_on' => $i->predicted_next_visit_on->toDateString(),
            'snoozed_until' => $i->snoozed_until?->toDateString(),
            'has_upcoming_booking' => $upcoming,
            'due' => ! $upcoming && ! $snoozed && $predicted->subDays($s['offset_days'])->lessThanOrEqualTo($today)
                && $predicted->addDays($s['late_days'])->greaterThanOrEqualTo($today),
        ];
    }
}
