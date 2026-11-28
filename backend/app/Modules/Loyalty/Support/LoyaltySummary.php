<?php

namespace App\Modules\Loyalty\Support;

use App\Core\Money\Money;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use Illuminate\Support\Collection;

/**
 * A customer's loyalty as every surface shows it (POS, dashboard, customer app): per program the
 * balance or the card progress, ready rewards and recent history. All figures come from the ledger
 * caches; nothing is computed on a client.
 */
final class LoyaltySummary
{
    /**
     * @param  Collection<int, LoyaltyProgram>  $programs
     * @return list<array<string, mixed>>
     */
    public static function for(int $customerId, Collection $programs, string $currency, int $historyLimit = 20): array
    {
        $accounts = LoyaltyAccount::query()->where('customer_id', $customerId)->whereIn('program_id', $programs->pluck('id'))->get()->keyBy('program_id');
        $rewards = LoyaltyReward::query()->where('customer_id', $customerId)->whereIn('program_id', $programs->pluck('id'))->where('status', 'available')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderBy('id')->get()->groupBy('program_id');
        $history = LoyaltyTransaction::query()->where('customer_id', $customerId)->whereIn('program_id', $programs->pluck('id'))
            ->orderByDesc('id')->limit($historyLimit)->get()->groupBy('program_id');

        return $programs->map(function (LoyaltyProgram $p) use ($accounts, $rewards, $history, $currency) {
            /** @var LoyaltyAccount|null $a */
            $a = $accounts->get($p->id);
            $base = [
                'id' => $p->public_id,
                'type' => $p->type,
                'name' => $p->getTranslations('name'),
                'history' => ($history->get($p->id) ?? collect())->map(fn (LoyaltyTransaction $t) => self::row($t))->values()->all(),
            ];
            if ($p->type === LoyaltyProgram::POINTS) {
                $r = $p->points();
                $balance = $a !== null ? $a->points_balance : 0;

                return $base + [
                    'points' => $balance,
                    'points_value' => Money::ofMinor(max(0, $balance) * $r->pointValue, $currency),
                    'rules' => $r->toArray(),
                    'can_redeem' => $balance >= $r->minRedeem,
                ];
            }
            $r = $p->punchCard();
            $ready = ($rewards->get($p->id) ?? collect())->map(fn (LoyaltyReward $w) => [
                'id' => $w->public_id,
                'expires_at' => $w->expires_at?->toIso8601ZuluString(),
            ])->values()->all();

            return $base + [
                'punches' => max(0, $a !== null ? $a->punches : 0),
                'required' => $r->requiredCount,
                'rules' => $r->toArray(),
                'rewards' => $ready,
                'reward_ready' => $ready !== [],
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(LoyaltyTransaction $t): array
    {
        return [
            'id' => $t->id,
            'type' => $t->type,
            'points' => $t->points,
            'punches' => $t->punches,
            'reason' => $t->reason,
            'source' => $t->source_type === 'pos_order' || $t->source_type === 'invoice' ? $t->source_type : (str_starts_with($t->source_type, 'expiry:') ? 'expiry' : $t->source_type),
            'expires_at' => $t->expires_at?->toIso8601ZuluString(),
            'at' => $t->created_at->toIso8601ZuluString(),
        ];
    }
}
