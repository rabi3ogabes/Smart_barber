<?php

namespace App\Modules\Payment\Enums;

enum PaymentMethodType: string
{
    case Cash = 'cash';
    case CardTerminal = 'card_terminal';
    case Online = 'online';
    case Wallet = 'wallet';
    case Other = 'other';

    /** Recorded at the counter as already received (no gateway round trip). */
    public function isImmediate(): bool
    {
        return $this !== self::Online;
    }
}
