<?php

namespace App\Modules\Loyalty\Actions;

use App\Modules\Loyalty\Events\LoyaltyRewardReady;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Support\Ledger;
use App\Modules\Loyalty\Support\LoyaltyPrograms;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Earns on a completed sale (run by the payment / completion listeners, never by a client):
 *  - points: `earn_per_unit` per whole currency unit charged on services, add-ons and products;
 *  - punch card: one punch per charged eligible service when the visit reaches `min_spend`;
 *    every `required_count` punches issue a reward.
 * Idempotent: one `earn` row per program and sale (unique source), so a replayed event earns nothing.
 */
final class EarnForOrder
{
    public function __invoke(PosOrder $order): void
    {
        if ($order->customer_id === null || $order->status !== OrderStatus::Completed || ! LoyaltyPrograms::enabled($order->salon_id)) {
            return;
        }
        $lines = LoyaltyPrograms::earnableLines($order);
        $base = (int) $lines->sum(fn (PosOrderItem $i) => $i->line_total);
        $scale = $order->money(0)->scale();
        $rewards = [];

        DB::transaction(function () use ($order, $lines, $base, $scale, &$rewards) {
            foreach (LoyaltyPrograms::at($order->branch_id) as $program) {
                if (Ledger::exists($program->id, 'pos_order', $order->id, 'earn')) {
                    continue;
                }
                [$points, $punches, $expires] = $this->amounts($program, $lines, $base, $scale);
                if ($points === 0 && $punches === 0) {
                    continue;
                }
                $account = Ledger::lockAccount($program->id, (int) $order->customer_id);
                Ledger::post($account, 'earn', $points, $punches, 'pos_order', $order->id, ['expires_at' => $expires]);
                if ($program->type === LoyaltyProgram::PUNCH_CARD) {
                    array_push($rewards, ...self::issueRewards($program, $account));
                }
            }
        }, attempts: 3);

        foreach ($rewards as $reward) {
            event(new LoyaltyRewardReady($reward));
        }
    }

    /**
     * Turns every full card into a reward: −required punches, one `redeem` row per reward (its source).
     *
     * @return list<LoyaltyReward>
     */
    public static function issueRewards(LoyaltyProgram $program, LoyaltyAccount $account): array
    {
        $rules = $program->punchCard();
        $issued = [];
        while ($account->punches >= $rules->requiredCount) {
            $reward = LoyaltyReward::query()->create([
                'program_id' => $program->id,
                'customer_id' => $account->customer_id,
                'status' => 'available',
                'expires_at' => $rules->expiryDays !== null ? now()->addDays($rules->expiryDays) : null,
            ]);
            $tx = Ledger::post($account, 'redeem', 0, -$rules->requiredCount, 'loyalty_reward', $reward->id, ['reason' => 'card_full']);
            $reward->forceFill(['issued_transaction_id' => $tx->id])->save();
            $issued[] = $reward;
        }

        return $issued;
    }

    /**
     * @param  iterable<PosOrderItem>  $lines
     * @return array{0: int, 1: int, 2: Carbon|null}
     */
    private function amounts(LoyaltyProgram $program, iterable $lines, int $base, int $scale): array
    {
        if ($program->type === LoyaltyProgram::POINTS) {
            $rules = $program->points();

            return [$rules->earn($base, $scale), 0, $rules->expiryDays !== null ? now()->addDays($rules->expiryDays) : null];
        }
        $rules = $program->punchCard();
        if ($base < $rules->minSpend) {
            return [0, 0, null];
        }
        $punches = 0;
        foreach ($lines as $line) {
            $punches += LoyaltyPrograms::punchesFor($line, $rules);
        }

        return [0, $punches, null];
    }
}
