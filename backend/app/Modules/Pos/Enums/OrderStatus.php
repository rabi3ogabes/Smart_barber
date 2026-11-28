<?php

namespace App\Modules\Pos\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Void = 'void';

    public function isClosedSale(): bool
    {
        return in_array($this, [self::Completed, self::PartiallyRefunded, self::Refunded], true);
    }
}
