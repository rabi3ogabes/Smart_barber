<?php

namespace App\Modules\Pos\Support;

use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Salon;

/**
 * Salon settings the POS reads (Settings key/value, edited in Salon settings → POS).
 */
final class PosSettings
{
    /** Discounts above this share of the discountable amount need `pos.discount.above_threshold`. */
    public const DISCOUNT_THRESHOLD_KEY = 'pos.discount_threshold_bp';

    public const DEFAULT_DISCOUNT_THRESHOLD_BP = 2000;

    /** Barbers may check out their own clients (permissions.md note 8). */
    public const BARBER_CHECKOUT_KEY = 'pos.barber_checkout';

    public static function discountThresholdBp(Salon $salon): int
    {
        return (int) Settings::get($salon, self::DISCOUNT_THRESHOLD_KEY, self::DEFAULT_DISCOUNT_THRESHOLD_BP);
    }

    public static function barberCheckout(Salon $salon): bool
    {
        return (bool) Settings::get($salon, self::BARBER_CHECKOUT_KEY, false);
    }
}
