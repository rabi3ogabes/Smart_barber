<?php

namespace App\Modules\Loyalty\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Support\Ledger;
use Illuminate\Support\Facades\DB;

/**
 * A manual correction (needs `loyalty.adjust`, checked by the caller): an `adjust` row with the
 * reason and the actor — the balance itself is never edited. Points can't go below zero; a card that
 * fills issues its reward.
 */
final class AdjustBalance
{
    public function __invoke(LoyaltyProgram $program, Customer $customer, User $actor, int $points, int $punches, string $reason): LoyaltyTransaction
    {
        if (($points === 0 && $punches === 0) || ($program->type === LoyaltyProgram::POINTS && $punches !== 0) || ($program->type === LoyaltyProgram::PUNCH_CARD && $points !== 0)) {
            throw new AppException(ErrorCode::ValidationFailed);
        }

        return DB::transaction(function () use ($program, $customer, $actor, $points, $punches, $reason) {
            $account = Ledger::lockAccount($program->id, $customer->id);
            if ($account->points_balance + $points < 0 || $account->punches + $punches < 0) {
                throw new AppException(ErrorCode::LoyaltyInsufficientPoints, data: ['balance' => $account->points_balance]);
            }
            $tx = Ledger::post($account, 'adjust', $points, $punches, 'adjustment', null, ['reason' => $reason], $actor);
            if ($program->type === LoyaltyProgram::PUNCH_CARD) {
                EarnForOrder::issueRewards($program, $account);
            }

            return $tx;
        });
    }
}
