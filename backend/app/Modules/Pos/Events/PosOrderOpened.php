<?php

namespace App\Modules\Pos\Events;

use App\Modules\Pos\Models\PosOrder;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A draft was opened from a booking. Modules may apply what the booking quote promised (a membership
 * covering the service, a ready reward), so the customer pays what they were shown.
 */
final class PosOrderOpened implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly PosOrder $order) {}
}
