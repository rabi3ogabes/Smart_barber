<?php

namespace App\Modules\Loyalty\Actions;

use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Support\Ledger;
use App\Modules\Loyalty\Support\LoyaltyPrograms;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use Illuminate\Support\Facades\DB;

/**
 * A sale was (partly) refunded: take back what it earned for the refunded units.
 *
 * What the sale should have earned is recomputed from the units still kept; the difference from what
 * was earned (net of earlier reversals) is posted as ONE `reverse` row per credit note. Points scale
 * with the money kept; punches count the eligible units kept (zero if the visit falls below the
 * minimum spend). If punches go negative because a reward was already issued, the newest unused
 * reward is voided and its punches given back. When the whole sale is refunded, points or a reward
 * the customer spent on it are returned too. Re-running it changes nothing.
 */
final class ReverseForRefund
{
    public function __construct(private readonly ReleaseRedemption $release) {}

    public function __invoke(PosOrder $order): void
    {
        if ($order->customer_id === null) {
            return;
        }
        $creditNoteId = Invoice::query()->where('pos_order_id', $order->id)->where('kind', Invoice::CREDIT_NOTE)->max('id');
        if ($creditNoteId === null) {
            return;
        }
        $lines = LoyaltyPrograms::earnableLines($order);
        $base = (int) $lines->sum(fn (PosOrderItem $i) => $i->line_total);
        $kept = (int) $lines->sum(fn (PosOrderItem $i) => LoyaltyPrograms::remainingTotal($i));

        DB::transaction(function () use ($order, $lines, $base, $kept, $creditNoteId) {
            $earns = LoyaltyTransaction::query()->where('source_type', 'pos_order')->where('source_id', $order->id)->where('type', 'earn')->get();
            foreach ($earns as $earn) {
                $program = LoyaltyProgram::withTrashed()->findOrFail($earn->program_id);
                $account = Ledger::lockAccount($program->id, $earn->customer_id);
                $reversed = LoyaltyTransaction::query()->where('reverses_id', $earn->id)->sharedLock()->get();
                [$targetPoints, $targetPunches] = $this->target($program, $earn, $lines, $base, $kept);
                $points = $earn->points + (int) $reversed->sum('points') - $targetPoints;
                $punches = $earn->punches + (int) $reversed->sum('punches') - $targetPunches;
                if (($points <= 0 && $punches <= 0) || Ledger::exists($program->id, 'invoice', (int) $creditNoteId, 'reverse')) {
                    continue;
                }
                Ledger::post($account, 'reverse', -max(0, $points), -max(0, $punches), 'invoice', (int) $creditNoteId, ['reverses_id' => $earn->id, 'reason' => 'refund']);
                $this->voidRewardsIfShort($program, $account);
            }
            $this->returnSpent($order);
        }, attempts: 3);
    }

    /**
     * @param  iterable<PosOrderItem>  $lines
     * @return array{0: int, 1: int}
     */
    private function target(LoyaltyProgram $program, LoyaltyTransaction $earn, iterable $lines, int $base, int $kept): array
    {
        if ($program->type === LoyaltyProgram::POINTS) {
            return [$base > 0 ? intdiv($earn->points * $kept, $base) : 0, 0];
        }
        $rules = $program->punchCard();
        if ($kept < $rules->minSpend) {
            return [0, 0];
        }
        $punches = 0;
        foreach ($lines as $line) {
            $punches += LoyaltyPrograms::punchesFor($line, $rules, remainingOnly: true);
        }

        return [0, min($punches, $earn->punches)];
    }

    private function voidRewardsIfShort(LoyaltyProgram $program, LoyaltyAccount $account): void
    {
        if ($program->type !== LoyaltyProgram::PUNCH_CARD) {
            return;
        }
        $required = $program->punchCard()->requiredCount;
        while ($account->punches < 0) {
            $reward = LoyaltyReward::query()->where('program_id', $program->id)->where('customer_id', $account->customer_id)
                ->where('status', 'available')->orderByDesc('id')->lockForUpdate()->first();
            if ($reward === null) {
                return; // already used: the shortfall stays as negative punches, repaid by later visits
            }
            $reward->forceFill(['status' => 'voided'])->save();
            Ledger::post($account, 'reverse', 0, $required, 'loyalty_reward', $reward->id, ['reverses_id' => $reward->issued_transaction_id, 'reason' => 'reward_voided']);
        }
    }

    /** A line wholly refunded gets back a reward used on it; a wholly refunded sale gets back its points. */
    private function returnSpent(PosOrder $order): void
    {
        $items = PosOrderItem::query()->where('pos_order_id', $order->id)->get()->keyBy('id');
        $fully = $order->status === OrderStatus::Refunded;
        foreach (PosOrderDiscount::query()->where('pos_order_id', $order->id)->where('source', 'loyalty')->get() as $d) {
            $line = $d->pos_order_item_id !== null ? $items->get($d->pos_order_item_id) : null;
            if ($fully || ($line !== null && $line->refunded_quantity >= $line->quantity)) {
                $this->release->forDiscount($d->id, 'refund');
            }
        }
    }
}
