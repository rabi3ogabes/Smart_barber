<?php

namespace App\Modules\Membership\Support;

use App\Core\Exceptions\ErrorCode;
use App\Modules\Pos\Models\PosOrder;

/**
 * What applying a membership did: how many lines it made free, and — when an included service was
 * NOT made free because of a limit — which limit, so the till can tell the customer why.
 */
final readonly class ApplyResult
{
    public function __construct(public PosOrder $order, public int $covered, public ?ErrorCode $limited) {}
}
