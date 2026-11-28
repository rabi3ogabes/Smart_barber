<?php

namespace App\Modules\Membership\Actions;

use App\Modules\Membership\Models\MembershipUsage;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives a membership use back: a `reverse` row (−quantity) linked to the use. The unique
 * `reverses_id` makes it once per use, however many paths (removal, void, refund) ask.
 */
final class ReleaseUsage
{
    public function __invoke(int $usageId, ?Model $actor = null): void
    {
        $use = MembershipUsage::query()->whereKey($usageId)->where('type', 'use')->first();
        if ($use === null || MembershipUsage::query()->where('reverses_id', $use->id)->exists()) {
            return;
        }
        MembershipUsage::query()->create([
            'customer_membership_id' => $use->customer_membership_id,
            'service_id' => $use->service_id,
            'booking_id' => $use->booking_id,
            'pos_order_item_id' => $use->pos_order_item_id,
            'type' => 'reverse',
            'quantity' => -$use->quantity,
            'reverses_id' => $use->id,
            'used_at' => $use->used_at,
            'actor_type' => $actor?->getMorphClass(),
            'actor_id' => $actor?->getKey(),
        ]);
    }
}
