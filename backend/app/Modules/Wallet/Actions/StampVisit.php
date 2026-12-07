<?php

namespace App\Modules\Wallet\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Loyalty\Actions\EarnForOrder;
use App\Modules\Loyalty\Events\LoyaltyRewardReady;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Support\Ledger;
use App\Modules\Wallet\Models\WalletPass;
use Illuminate\Support\Facades\DB;

/**
 * One stamp for a visit, from the desk scan — for salons that stamp at the door rather than at the
 * till. It posts to the same punch-card ledger (no second counter) and issues the reward when the
 * card fills. At most one stamp per card per salon-local day: the source is the local date, and the
 * ledger's unique (program, source, type) makes a second tap — or a concurrent one — a no-op. A
 * card already stamped today by a sale cannot be stamped again by hand.
 */
final class StampVisit
{
    public function __invoke(WalletPass $pass, User $actor): WalletPass
    {
        $program = $pass->program;
        if (! IssuePass::eligible($program) || ! $program->is_active) {
            throw new AppException(ErrorCode::WalletNotAvailable);
        }
        $salon = Salon::query()->findOrFail($pass->salon_id);
        $today = now($salon->timezone);
        $day = (int) $today->format('Ymd');
        $sourceType = 'visit:'.$pass->customer_id;
        $rewards = [];

        DB::transaction(function () use ($pass, $program, $actor, $today, $day, $sourceType, &$rewards) {
            $account = Ledger::lockAccount($program->id, $pass->customer_id);
            $from = $today->copy()->startOfDay()->utc();
            $stampedBySale = LoyaltyTransaction::query()->where('program_id', $program->id)->where('customer_id', $pass->customer_id)
                ->where('type', 'earn')->where('punches', '>', 0)->where('created_at', '>=', $from)->exists();
            if ($stampedBySale || Ledger::exists($program->id, $sourceType, $day, 'earn')) {
                throw new AppException(ErrorCode::WalletAlreadyStamped);
            }
            Ledger::post($account, 'earn', 0, 1, $sourceType, $day, ['reason' => 'desk_scan'], $actor);
            $rewards = EarnForOrder::issueRewards($program, $account);
        }, attempts: 3);

        foreach ($rewards as $reward) {
            event(new LoyaltyRewardReady($reward));
        }

        return $pass->refresh();
    }
}
