<?php

namespace App\Modules\Loyalty\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A customer's balance in a program changed (any ledger row). Dispatched after the transaction
 * commits, so listeners (wallet cards) always read the committed caches.
 */
final class LoyaltyLedgerChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $salonId,
        public readonly int $programId,
        public readonly int $customerId,
    ) {}
}
