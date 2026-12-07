<?php

namespace App\Modules\Billing\Support;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Modules\Billing\Models\Addon;

/**
 * What a locked feature page shows: the add-on that unlocks it, its price, and whether the person
 * looking may add it to the plan (billing.manage) or should ask the owner. Paying happens on the
 * billing page through the normal add-on invoice.
 */
final class AddonOffer
{
    /** @return array<string, mixed> */
    public static function for(string $featureKey, User $user): array
    {
        $addon = Addon::query()->where('feature_key', $featureKey)->where('is_active', true)->orderBy('sort_order')->first();

        return [
            'addon' => $addon === null ? null : BillingPresenter::addon($addon),
            'can_buy' => Access::scope($user, 'billing.manage') !== null,
            'billing_url' => '/settings/billing',
        ];
    }
}
