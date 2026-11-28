<?php

namespace App\Modules\Pos\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Pos\Models\CashMovement;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Support\ShiftReport;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Cash drawer: open with a counted float, paid in / paid out during the shift, close with the
 * counted cash. Expected cash and the variance are computed by ShiftReport, never typed in.
 */
final class CashShifts
{
    public function open(Branch $branch, User $actor, int $openingFloat, ?string $notes = null): CashShift
    {
        if ($openingFloat < 0) {
            throw new AppException(ErrorCode::PaymentAmountInvalid);
        }
        try {
            return CashShift::query()->create([
                'branch_id' => $branch->id,
                'status' => 'open',
                'opened_by' => $actor->id,
                'opened_at' => now(),
                'opening_float' => $openingFloat,
                'currency' => Salon::query()->findOrFail($branch->salon_id)->currency,
                'notes' => $notes,
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new AppException(ErrorCode::CashShiftAlreadyOpen);
            }
            throw $e;
        }
    }

    /**
     * @param  'paid_in'|'paid_out'  $type
     */
    public function move(CashShift $shift, User $actor, string $type, int $amount, string $reason): CashMovement
    {
        if ($amount <= 0) {
            throw new AppException(ErrorCode::PaymentAmountInvalid);
        }

        return DB::transaction(function () use ($shift, $actor, $type, $amount, $reason) {
            $locked = CashShift::query()->whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                throw new AppException(ErrorCode::CashShiftNotOpen);
            }

            return CashMovement::query()->create([
                'cash_shift_id' => $locked->id, 'type' => $type, 'amount' => $amount, 'currency' => $locked->currency,
                'reason' => $reason, 'actor_id' => $actor->id,
            ]);
        });
    }

    public function close(CashShift $shift, User $actor, int $countedCash, ?string $notes = null): CashShift
    {
        if ($countedCash < 0) {
            throw new AppException(ErrorCode::PaymentAmountInvalid);
        }

        return DB::transaction(function () use ($shift, $actor, $countedCash, $notes) {
            $locked = CashShift::query()->whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                throw new AppException(ErrorCode::CashShiftNotOpen);
            }
            $expected = ShiftReport::for($locked)['expected'];
            $locked->forceFill([
                'status' => 'closed',
                'closed_by' => $actor->id,
                'closed_at' => now(),
                'expected_cash' => $expected,
                'counted_cash' => $countedCash,
                'variance' => $countedCash - $expected,
                'notes' => $notes ?? $locked->notes,
            ])->save();

            return $locked;
        });
    }
}
