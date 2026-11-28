<?php

namespace App\Modules\Loyalty\Actions;

use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Support\Ledger;
use Illuminate\Support\Facades\DB;

/**
 * Daily expiry for the current tenant (scheduled `loyalty:expire`):
 *  - rewards past their date → expired;
 *  - points, first in first out: what has expired is the expired credits not yet consumed by any
 *    debit (redemptions, reversals, earlier expiries), never more than the balance. One `expire` row
 *    per account per day (unique source), so a second run the same day does nothing.
 */
final class ExpireLoyalty
{
    /**
     * @return array{points: int, rewards: int}
     */
    public function __invoke(): array
    {
        $rewards = 0;
        LoyaltyReward::query()->where('status', 'available')->whereNotNull('expires_at')->where('expires_at', '<=', now())->orderBy('id')
            ->each(function (LoyaltyReward $r) use (&$rewards) {
                $rewards += LoyaltyReward::query()->whereKey($r->id)->where('status', 'available')->update(['status' => 'expired', 'updated_at' => now()]);
            });

        $points = 0;
        $source = 'expiry:'.now()->format('Ymd');
        $programs = LoyaltyProgram::query()->where('type', LoyaltyProgram::POINTS)->pluck('id');
        LoyaltyAccount::query()->whereIn('program_id', $programs)->where('points_balance', '>', 0)->orderBy('id')
            ->each(function (LoyaltyAccount $a) use (&$points, $source) {
                $points += DB::transaction(function () use ($a, $source) {
                    $account = Ledger::lockAccount($a->program_id, $a->customer_id);
                    if (Ledger::exists($account->program_id, $source, $account->id, 'expire')) {
                        return 0;
                    }
                    $rows = LoyaltyTransaction::query()->where('program_id', $account->program_id)->where('customer_id', $account->customer_id);
                    $expiredCredits = (int) (clone $rows)->where('points', '>', 0)->whereNotNull('expires_at')->where('expires_at', '<=', now())->sum('points');
                    $debits = -(int) (clone $rows)->where('points', '<', 0)->sum('points');
                    $due = min($account->points_balance, max(0, $expiredCredits - $debits));
                    if ($due > 0) {
                        Ledger::post($account, 'expire', -$due, 0, $source, $account->id, ['reason' => 'expiry']);
                    }

                    return $due;
                });
            });

        return ['points' => $points, 'rewards' => $rewards];
    }
}
