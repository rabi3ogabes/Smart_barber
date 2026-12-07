<?php

namespace App\Modules\Loyalty\Support;

use App\Core\Tenancy\Tenancy;
use App\Modules\Loyalty\Events\LoyaltyLedgerChanged;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The only writer of loyalty_transactions and the cached account balances. Call inside a
 * transaction; the account row is locked FOR UPDATE first, so concurrent writers queue.
 */
final class Ledger
{
    public static function lockAccount(int $programId, int $customerId): LoyaltyAccount
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Loyalty ledger writes run inside a transaction.');
        }
        $find = fn () => LoyaltyAccount::query()->where('program_id', $programId)->where('customer_id', $customerId)->lockForUpdate()->first();
        $account = $find();
        if ($account === null) {
            DB::table('loyalty_accounts')->insertOrIgnore([
                'salon_id' => Tenancy::id(), 'program_id' => $programId, 'customer_id' => $customerId,
                'points_balance' => 0, 'punches' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $account = $find() ?? throw new LogicException('Loyalty account could not be created.');
        }

        return $account;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public static function post(LoyaltyAccount $account, string $type, int $points, int $punches, string $sourceType, ?int $sourceId, array $extra = [], ?Model $actor = null): LoyaltyTransaction
    {
        $tx = LoyaltyTransaction::query()->create($extra + [
            'program_id' => $account->program_id,
            'customer_id' => $account->customer_id,
            'type' => $type,
            'points' => $points,
            'punches' => $punches,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
        ]);
        $account->forceFill([
            'points_balance' => $account->points_balance + $points,
            'punches' => $account->punches + $punches,
        ])->save();
        event(new LoyaltyLedgerChanged((int) $account->salon_id, $account->program_id, $account->customer_id));

        return $tx;
    }

    /**
     * Has this source already produced a row of this type? A locking read, so inside a transaction it
     * sees rows committed while it waited for the account lock (not an older REPEATABLE READ snapshot).
     */
    public static function exists(int $programId, string $sourceType, int $sourceId, string $type): bool
    {
        return LoyaltyTransaction::query()->where('program_id', $programId)->where('source_type', $sourceType)->where('source_id', $sourceId)->where('type', $type)->sharedLock()->exists();
    }
}
