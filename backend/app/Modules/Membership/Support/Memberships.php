<?php

namespace App\Modules\Membership\Support;

use App\Core\Features\Feature;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipPlan;
use Carbon\CarbonImmutable;

/**
 * Starting and extending terms — shared by POS sales, POS renewals and recurring charges.
 */
final class Memberships
{
    public static function enabled(int $salonId): bool
    {
        return Feature::enabled($salonId, Feature::MEMBERSHIP);
    }

    public static function start(MembershipPlan $plan, int $customerId, int $branchId, int $price, string $currency, CarbonImmutable $today): CustomerMembership
    {
        $end = Terms::end($today, $plan->period);

        return CustomerMembership::query()->create([
            'customer_id' => $customerId,
            'plan_id' => $plan->id,
            'home_branch_id' => $branchId,
            'status' => CustomerMembership::ACTIVE,
            'starts_on' => $today->toDateString(),
            'period_starts_on' => $today->toDateString(),
            'ends_on' => $end->toDateString(),
            'renew_at' => $end->addDay()->toDateString(),
            'price_snapshot' => $price,
            'currency' => $currency,
        ]);
    }

    /** The next term's start: the day after the current one ends. */
    public static function nextStart(CustomerMembership $cm): CarbonImmutable
    {
        return CarbonImmutable::parse($cm->ends_on->toDateString())->addDay();
    }

    /**
     * Pays the next term of a LOCKED membership with [charge]: the end date moves out by one term.
     * Paid early, the current term carries on and the new one starts when the current one ends (the
     * daily run rolls the term over); paid in the grace days, the new term starts now. Pauses reset
     * per term.
     */
    public static function extend(CustomerMembership $cm, MembershipCharge $charge, CarbonImmutable $today): CustomerMembership
    {
        $plan = MembershipPlan::withTrashed()->findOrFail($cm->plan_id);
        $start = CarbonImmutable::parse($charge->period_start->toDateString());
        $end = Terms::end($start, $plan->period);
        $cm->forceFill(['ends_on' => $end->toDateString(), 'renew_at' => $end->addDay()->toDateString()]);
        if ($start->lte($today)) {
            self::roll($cm, $start);
        }
        $cm->save();
        $charge->forceFill(['status' => 'paid', 'period_end' => $end->toDateString()])->save();

        return $cm;
    }

    /** Starts the term that begins on [start] (usage limits and pauses count from here). */
    public static function roll(CustomerMembership $cm, CarbonImmutable $start): void
    {
        $cm->forceFill(['period_starts_on' => $start->toDateString(), 'pauses_used' => 0]);
    }
}
