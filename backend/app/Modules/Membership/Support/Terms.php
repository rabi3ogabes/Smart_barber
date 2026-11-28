<?php

namespace App\Modules\Membership\Support;

use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipUsage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Membership calendar rules. Terms are whole local days in the branch's time zone (rule 5: stored
 * UTC, computed locally): a monthly term bought on 15 March runs 15 March … 14 April.
 */
final class Terms
{
    /** Days after a term ends during which a renewal still continues the same membership. */
    public const GRACE_DAYS = 3;

    public static function end(CarbonImmutable $start, string $period): CarbonImmutable
    {
        return $start->addMonthsNoOverflow(MembershipPlan::PERIODS[$period] ?? 1)->subDay();
    }

    public static function timezone(?int $branchId): string
    {
        $tz = $branchId !== null ? Branch::query()->whereKey($branchId)->value('timezone') : null;

        return (string) ($tz ?? Tenancy::current()->timezone ?? 'Asia/Qatar');
    }

    public static function today(string $tz): CarbonImmutable
    {
        return CarbonImmutable::now($tz)->startOfDay();
    }

    /** A local calendar date as the UTC instant its day starts. */
    public static function startUtc(Carbon|CarbonImmutable $date, string $tz): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString(), $tz)->utc();
    }

    /** Can [cm] be used today (local date [today]) at [branchId]? */
    public static function usable(CustomerMembership $cm, MembershipPlan $plan, int $branchId, CarbonImmutable $today): bool
    {
        return $cm->status === CustomerMembership::ACTIVE
            && $plan->appliesAt($branchId)
            && $cm->period_starts_on->toDateString() <= $today->toDateString()
            && $cm->ends_on->toDateString() >= $today->toDateString();
    }

    /**
     * Where the term containing [today] started: the latest paid term that has begun (a renewal paid
     * early starts when the previous term ends, even before the daily run rolls it over).
     */
    public static function currentStart(CustomerMembership $cm, CarbonImmutable $today, bool $locking = false): CarbonImmutable
    {
        $paid = MembershipCharge::query()->where('customer_membership_id', $cm->id)->where('status', 'paid')
            ->where('period_start', '<=', $today->toDateString())->when($locking, fn ($q) => $q->sharedLock())->max('period_start');
        $start = CarbonImmutable::parse($cm->period_starts_on->toDateString());

        return $paid !== null && CarbonImmutable::parse((string) $paid)->gt($start) ? CarbonImmutable::parse((string) $paid) : $start;
    }

    /**
     * Net uses of one service in the term containing [today]. Pass [locking] inside a transaction that
     * holds the membership lock: a locking read sees the latest committed uses, not the snapshot the
     * transaction may have taken before it waited for the lock (REPEATABLE READ).
     */
    public static function usedInTerm(CustomerMembership $cm, int $serviceId, CarbonImmutable $today, string $tz, bool $locking = false): int
    {
        return (int) MembershipUsage::query()->where('customer_membership_id', $cm->id)->where('service_id', $serviceId)
            ->where('used_at', '>=', self::startUtc(self::currentStart($cm, $today, $locking), $tz))->when($locking, fn ($q) => $q->sharedLock())->sum('quantity');
    }

    /** Net uses (all services) on the local day [today]. */
    public static function usedOn(CustomerMembership $cm, CarbonImmutable $today, string $tz, bool $locking = false): int
    {
        $from = self::startUtc($today, $tz);

        return (int) MembershipUsage::query()->where('customer_membership_id', $cm->id)
            ->where('used_at', '>=', $from)->where('used_at', '<', $from->addDay())->when($locking, fn ($q) => $q->sharedLock())->sum('quantity');
    }
}
