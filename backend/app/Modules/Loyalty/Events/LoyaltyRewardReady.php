<?php

namespace App\Modules\Loyalty\Events;

use App\Modules\Loyalty\Models\LoyaltyReward;
use Illuminate\Foundation\Events\Dispatchable;

/** A punch card filled and a reward is ready (dispatched after commit; notifications arrive in Phase 11). */
final class LoyaltyRewardReady
{
    use Dispatchable;

    public function __construct(public readonly LoyaltyReward $reward) {}
}
