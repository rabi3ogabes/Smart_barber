<?php

namespace App\Modules\Pos\Support;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\PosOrder;

final class OrderLock
{
    /** Re-reads the order FOR UPDATE (call inside a transaction) and requires a draft. */
    public static function draft(PosOrder $order): PosOrder
    {
        $locked = PosOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
        if ($locked->status !== OrderStatus::Draft) {
            throw new AppException(ErrorCode::PosOrderNotDraft);
        }

        return $locked;
    }
}
