<?php

namespace App\Modules\Membership\Actions;

use App\Modules\Membership\Jobs\ChargeRenewal;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Support\Memberships;
use App\Modules\Membership\Support\Terms;
use Illuminate\Support\Facades\DB;

/**
 * The daily membership run for the current tenant (scheduled `memberships:run`), each step on
 * locked rows and safe to repeat:
 *  1. paused memberships whose pause has ended resume;
 *  2. memberships due (renew_at reached, auto-renew on, not cancelling) get ONE pending charge for
 *     the next term (unique per term); with a saved payment method it is charged by a queued job,
 *     otherwise reception renews it at the POS;
 *  3. terms that began after an early renewal roll over (usage limits and pauses restart);
 *  4. memberships past their term: cancelling ones become cancelled at once; unpaid ones expire
 *     after the grace days, and their pending charge fails.
 */
final class RunRenewals
{
    /**
     * @return array{resumed: int, due: int, rolled: int, ended: int}
     */
    public function __invoke(): array
    {
        $out = ['resumed' => 0, 'due' => 0, 'rolled' => 0, 'ended' => 0];
        CustomerMembership::query()->whereIn('status', [CustomerMembership::ACTIVE, CustomerMembership::PAUSED])->orderBy('id')
            ->each(function (CustomerMembership $row) use (&$out) {
                DB::transaction(function () use ($row, &$out) {
                    $cm = CustomerMembership::query()->whereKey($row->id)->lockForUpdate()->first();
                    if ($cm === null || ! $cm->isLive()) {
                        return;
                    }
                    $today = Terms::today(Terms::timezone($cm->home_branch_id));
                    $d = $today->toDateString();
                    if ($cm->status === CustomerMembership::PAUSED && $cm->paused_until !== null && $cm->paused_until->toDateString() < $d) {
                        $cm->status = CustomerMembership::ACTIVE;
                        $out['resumed']++;
                    }
                    $start = Terms::currentStart($cm, $today);
                    if ($start->toDateString() !== $cm->period_starts_on->toDateString()) {
                        Memberships::roll($cm, $start);
                        $out['rolled']++;
                    }
                    if ($cm->cancelled_at !== null && $cm->ends_on->toDateString() < $d) {
                        $cm->status = CustomerMembership::CANCELLED;
                        $out['ended']++;
                    } elseif ($cm->ends_on->toDateString() < $today->subDays(Terms::GRACE_DAYS)->toDateString()) {
                        $cm->status = CustomerMembership::EXPIRED;
                        MembershipCharge::query()->where('customer_membership_id', $cm->id)->where('status', 'pending')->update(['status' => 'failed', 'updated_at' => now()]);
                        $out['ended']++;
                    } elseif ($cm->status === CustomerMembership::ACTIVE && $cm->auto_renew && $cm->cancelled_at === null && $cm->renew_at->toDateString() <= $d) {
                        $out['due'] += $this->due($cm) ? 1 : 0;
                    }
                    $cm->save();
                });
            });

        return $out;
    }

    private function due(CustomerMembership $cm): bool
    {
        $start = Memberships::nextStart($cm);
        $charge = MembershipCharge::query()->firstOrCreate(
            ['customer_membership_id' => $cm->id, 'period_start' => $start->toDateString()],
            ['kind' => 'renewal', 'status' => 'pending', 'period_end' => $start->toDateString()],
        );
        if (! $charge->wasRecentlyCreated) {
            return false;
        }
        if ($cm->gateway_subscription_ref !== null) {
            ChargeRenewal::dispatch($charge->id, $cm->salon_id)->afterCommit();
        }

        return true;
    }
}
