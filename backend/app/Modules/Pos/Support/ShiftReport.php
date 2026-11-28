<?php

namespace App\Modules\Pos\Support;

use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Pos\Models\CashMovement;
use App\Modules\Pos\Models\CashShift;

/**
 * Expected cash for a shift = opening float + cash taken − cash refunded + paid in − paid out
 * (cash payments store the applied amount; change handed back never entered the drawer).
 */
final class ShiftReport
{
    /**
     * @return array{opening: int, cash_sales: int, cash_refunds: int, paid_in: int, paid_out: int, expected: int, counted: int|null, variance: int|null, sales_count: int}
     */
    public static function for(CashShift $shift): array
    {
        $payments = Payment::query()->where('cash_shift_id', $shift->id)->where('status', PaymentStatus::Succeeded->value);
        $sales = (int) (clone $payments)->where('amount', '>', 0)->sum('amount');
        $refunds = (int) -(clone $payments)->where('amount', '<', 0)->sum('amount');
        $in = (int) CashMovement::query()->where('cash_shift_id', $shift->id)->where('type', 'paid_in')->sum('amount');
        $out = (int) CashMovement::query()->where('cash_shift_id', $shift->id)->where('type', 'paid_out')->sum('amount');
        $expected = $shift->opening_float + $sales - $refunds + $in - $out;

        return [
            'opening' => $shift->opening_float,
            'cash_sales' => $sales,
            'cash_refunds' => $refunds,
            'paid_in' => $in,
            'paid_out' => $out,
            'expected' => $shift->status === 'closed' ? (int) $shift->expected_cash : $expected,
            'counted' => $shift->counted_cash,
            'variance' => $shift->variance,
            'sales_count' => (clone $payments)->where('amount', '>', 0)->count(),
        ];
    }
}
