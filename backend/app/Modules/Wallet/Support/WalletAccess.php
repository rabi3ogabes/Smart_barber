<?php

namespace App\Modules\Wallet\Support;

use App\Core\Features\Feature;
use App\Core\Tenancy\Tenancy;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Wallet\Models\WalletCardDesign;

/**
 * Is the wallet card on for the current salon, and which design is live? Wallet cards need both
 * the `wallet_cards` add-on and the `loyalty` module (the card shows punch-card stamps).
 */
final class WalletAccess
{
    public static function enabled(?int $salonId = null): bool
    {
        $salonId ??= Tenancy::id();

        return $salonId !== null && Feature::enabled($salonId, Feature::WALLET_CARDS) && Feature::enabled($salonId, Feature::LOYALTY);
    }

    /** The salon's live card: active design on an active punch-card program (first one wins). */
    public static function activeCard(): ?WalletCardDesign
    {
        return WalletCardDesign::query()->where('is_active', true)
            ->whereHas('program', fn ($q) => $q->where('type', LoyaltyProgram::PUNCH_CARD)->where('is_active', true))
            ->orderBy('id')->first();
    }
}
