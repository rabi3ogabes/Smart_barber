<?php

namespace App\Modules\Membership\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Support\Terms;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pause, resume and cancel (`membership.pause_cancel`, checked by the caller), each on the locked row.
 *  - pause: active only, at most `max_pauses_per_term` times per term, 1 … `max_pause_days` days
 *    from today; the term (and the renewal date) move out by the paused days;
 *  - resume: early resumption gives back the unused paused days;
 *  - cancel: now (status cancelled, no further use) or at the end of the paid term (no renewal).
 */
final class ManageMembership
{
    public function pause(CustomerMembership $cm, int $days): CustomerMembership
    {
        return $this->locked($cm, function (CustomerMembership $cm, MembershipPlan $plan, CarbonImmutable $today) use ($days) {
            if ($cm->status !== CustomerMembership::ACTIVE || $cm->cancelled_at !== null) {
                throw new AppException(ErrorCode::MembershipInvalidTransition);
            }
            if ($days < 1 || $days > $plan->max_pause_days || $cm->pauses_used >= $plan->max_pauses_per_term) {
                throw new AppException(ErrorCode::MembershipPauseNotAllowed, data: ['max_days' => $plan->max_pause_days, 'pauses_left' => max(0, $plan->max_pauses_per_term - $cm->pauses_used)]);
            }
            $cm->forceFill([
                'status' => CustomerMembership::PAUSED,
                'paused_from' => $today->toDateString(),
                'paused_until' => $today->addDays($days - 1)->toDateString(),
                'ends_on' => $cm->ends_on->copy()->addDays($days)->toDateString(),
                'renew_at' => $cm->renew_at->copy()->addDays($days)->toDateString(),
                'pauses_used' => $cm->pauses_used + 1,
            ])->save();
        });
    }

    public function resume(CustomerMembership $cm): CustomerMembership
    {
        return $this->locked($cm, function (CustomerMembership $cm, MembershipPlan $plan, CarbonImmutable $today) {
            if ($cm->status !== CustomerMembership::PAUSED || $cm->paused_until === null) {
                throw new AppException(ErrorCode::MembershipInvalidTransition);
            }
            $until = CarbonImmutable::parse($cm->paused_until->toDateString());
            $unused = $until->gte($today) ? (int) $today->diffInDays($until) + 1 : 0;
            $cm->forceFill([
                'status' => CustomerMembership::ACTIVE,
                'paused_until' => $unused > 0 ? $today->subDay()->toDateString() : $cm->paused_until->toDateString(),
                'ends_on' => $cm->ends_on->copy()->subDays($unused)->toDateString(),
                'renew_at' => $cm->renew_at->copy()->subDays($unused)->toDateString(),
            ])->save();
        });
    }

    public function cancel(CustomerMembership $cm, bool $atPeriodEnd): CustomerMembership
    {
        return $this->locked($cm, function (CustomerMembership $cm) use ($atPeriodEnd) {
            if (! $cm->isLive() || ($atPeriodEnd && $cm->cancelled_at !== null)) {
                throw new AppException(ErrorCode::MembershipInvalidTransition);
            }
            $cm->forceFill(['auto_renew' => false, 'cancelled_at' => now()]);
            if (! $atPeriodEnd) {
                $cm->status = CustomerMembership::CANCELLED;
            }
            $cm->save();
        });
    }

    /**
     * @param  callable(CustomerMembership, MembershipPlan, CarbonImmutable): void  $change
     */
    private function locked(CustomerMembership $cm, callable $change): CustomerMembership
    {
        return DB::transaction(function () use ($cm, $change) {
            $locked = CustomerMembership::query()->whereKey($cm->id)->lockForUpdate()->firstOrFail();
            $change($locked, MembershipPlan::withTrashed()->findOrFail($locked->plan_id), Terms::today(Terms::timezone($locked->home_branch_id)));

            return $locked;
        });
    }
}
