<?php

namespace App\Modules\Pos\Enums;

/**
 * POS line types. `due` settles the customer's outstanding balance (no-show fees, Phase 4 ledger);
 * it is neither discounted nor taxed, like a tip.
 */
enum ItemType: string
{
    case Service = 'service';
    case Addon = 'addon';
    case Product = 'product';
    case Tip = 'tip';
    case Due = 'due';

    /** A membership purchase or renewal (sold by the Membership module): taxed, never discounted. */
    case Membership = 'membership';

    public function isDiscountable(): bool
    {
        return in_array($this, [self::Service, self::Addon, self::Product], true);
    }

    public function isTaxable(): bool
    {
        return $this->isDiscountable() || $this === self::Membership;
    }
}
