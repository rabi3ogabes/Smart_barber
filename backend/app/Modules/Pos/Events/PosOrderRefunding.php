<?php

namespace App\Modules\Pos\Events;

use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A refund is about to commit (dispatched INSIDE the refund transaction). Modules that booked
 * something against the sold lines (commissions) reverse it here, so the refund and its reversals
 * commit — or roll back — together.
 */
final class PosOrderRefunding
{
    use Dispatchable;

    /** @param list<array{item: PosOrderItem, quantity: int, amount: int, tax: int}> $parts */
    public function __construct(public readonly PosOrder $order, public readonly array $parts) {}
}
