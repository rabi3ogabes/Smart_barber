<?php

namespace App\Modules\Loyalty\Actions;

use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Support\Ledger;
use Illuminate\Support\Facades\DB;

/**
 * Gives back what a loyalty discount spent: its points return (a `reverse` row) and a reward becomes
 * available again (or expired, if its date passed meanwhile). Used when the discount is removed from
 * a draft, the draft is voided, or the sale is refunded. Once per discount (unique source).
 */
final class ReleaseRedemption
{
    public function forDiscount(int $discountId, string $reason): void
    {
        DB::transaction(function () use ($discountId, $reason) {
            $redeem = LoyaltyTransaction::query()->where('source_type', 'pos_order_discount')->where('source_id', $discountId)->where('type', 'redeem')->first();
            if ($redeem === null || Ledger::exists($redeem->program_id, 'pos_order_discount', $discountId, 'reverse')) {
                return;
            }
            $account = Ledger::lockAccount($redeem->program_id, $redeem->customer_id);
            Ledger::post($account, 'reverse', -$redeem->points, -$redeem->punches, 'pos_order_discount', $discountId, ['reverses_id' => $redeem->id, 'reason' => $reason]);
            $reward = LoyaltyReward::query()->where('redeemed_transaction_id', $redeem->id)->lockForUpdate()->first();
            if ($reward !== null) {
                $expired = $reward->expires_at !== null && $reward->expires_at->isPast();
                $reward->forceFill(['status' => $expired ? 'expired' : 'available', 'redeemed_transaction_id' => null])->save();
            }
        });
    }
}
