<?php

namespace App\Modules\Pos\Events;

use App\Modules\Pos\Models\PosOrder;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A discount was taken off a draft. Dispatched inside the edit transaction, so modules that own the
 * discount's source (loyalty points or a reward, a membership use) give it back atomically.
 */
final class PosDiscountRemoved
{
    use Dispatchable;

    /**
     * @param  array{id: int, source: string, source_ref_type: string|null, source_ref_id: int|null, pos_order_item_id: int|null}  $discount
     */
    public function __construct(public readonly PosOrder $order, public readonly array $discount) {}
}
