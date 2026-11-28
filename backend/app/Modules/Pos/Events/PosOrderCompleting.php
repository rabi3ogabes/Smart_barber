<?php

namespace App\Modules\Pos\Events;

use App\Modules\Pos\Models\PosOrder;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Checkout is about to commit (dispatched INSIDE the checkout transaction, with the order locked and
 * already marked completed). Modules that sell something through the POS (a membership) fulfil it
 * here, so the sale and what it bought commit — or roll back — together.
 */
final class PosOrderCompleting
{
    use Dispatchable;

    public function __construct(public readonly PosOrder $order) {}
}
