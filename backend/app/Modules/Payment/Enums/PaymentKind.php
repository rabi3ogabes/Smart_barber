<?php

namespace App\Modules\Payment\Enums;

enum PaymentKind: string
{
    case Payment = 'payment';
    case Refund = 'refund';
}
