<?php

namespace App\Modules\Pos\Events;

use App\Modules\Pos\Models\PosOrder;
use Illuminate\Foundation\Events\Dispatchable;

/** A draft was voided (inside the transaction): give back anything it had reserved. */
final class PosOrderVoided
{
    use Dispatchable;

    public function __construct(public readonly PosOrder $order) {}
}
