<?php

namespace App\Modules\Commission\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Commission\Models\BarberCommission;
use App\Modules\Commission\Models\CommissionDeduction;
use App\Modules\Commission\Models\CommissionStatement;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Commission statements (ADR-018). A statement collects a barber's ledger lines whose local date
 * falls in the period and that no other statement holds. While it's a draft it can be refreshed
 * (new sales and refunds in the period are picked up) and deductions added or removed. Approving
 * locks it: totals, lines and deductions never change again. Anything that happens afterwards —
 * a refund of a sale in a locked period — is a new line in the period it happens in.
 */
final class Statements
{
    public const MAX_DAYS = 62;

    public function generate(Barber $barber, string $from, string $to): CommissionStatement
    {
        $salon = Salon::query()->findOrFail($barber->salon_id);
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $from, $tz);
        $end = CarbonImmutable::createFromFormat('!Y-m-d', $to, $tz);
        if ($start === null || $end === null || $end->lessThan($start) || $start->diffInDays($end) + 1 > self::MAX_DAYS) {
            throw new AppException(ErrorCode::CommissionPeriodInvalid);
        }
        $overlap = CommissionStatement::query()->where('barber_id', $barber->id)
            ->where('period_start', '<=', $to)->where('period_end', '>=', $from)
            ->where(fn ($q) => $q->where('period_start', '!=', $from)->orWhere('period_end', '!=', $to))->exists();
        if ($overlap) {
            throw new AppException(ErrorCode::CommissionPeriodInvalid);
        }

        return DB::transaction(function () use ($barber, $salon, $from, $to, $start, $end) {
            $statement = CommissionStatement::query()->where('barber_id', $barber->id)->where('period_start', $from)->where('period_end', $to)->lockForUpdate()->first()
                ?? CommissionStatement::query()->create(['barber_id' => $barber->id, 'period_start' => $from, 'period_end' => $to, 'currency' => $salon->currency]);
            if ($statement->isLocked()) {
                throw new AppException(ErrorCode::CommissionStatementLocked);
            }
            BarberCommission::query()->where('statement_id', $statement->id)->get()->each(fn (BarberCommission $c) => $c->forceFill(['statement_id' => null])->save());
            BarberCommission::query()->where('barber_id', $barber->id)->whereNull('statement_id')
                ->where('occurred_at', '>=', $start->startOfDay()->utc())->where('occurred_at', '<', $end->addDay()->startOfDay()->utc())
                ->lockForUpdate()->get()->each(fn (BarberCommission $c) => $c->forceFill(['statement_id' => $statement->id])->save());

            return $this->total($statement);
        });
    }

    public function addDeduction(CommissionStatement $statement, int $amount, string $reason, User $actor): CommissionDeduction
    {
        if ($amount < 1) {
            throw new AppException(ErrorCode::ValidationFailed);
        }

        return DB::transaction(function () use ($statement, $amount, $reason, $actor) {
            $statement = $this->draft($statement);
            $d = CommissionDeduction::query()->create(['statement_id' => $statement->id, 'amount' => $amount, 'reason' => $reason, 'created_by' => $actor->id]);
            $this->total($statement);

            return $d;
        });
    }

    public function removeDeduction(CommissionDeduction $deduction): void
    {
        DB::transaction(function () use ($deduction) {
            $statement = $this->draft(CommissionStatement::query()->findOrFail($deduction->statement_id));
            $deduction->delete();
            $this->total($statement);
        });
    }

    /** Approves and locks. */
    public function approve(CommissionStatement $statement, User $approver): CommissionStatement
    {
        return DB::transaction(function () use ($statement, $approver) {
            $statement = $this->total($this->draft($statement));
            $statement->forceFill(['status' => CommissionStatement::APPROVED, 'approved_by' => $approver->id, 'approved_at' => now()])->save();
            AuditLogger::record('commission.statement_approved', $statement, ['status' => CommissionStatement::DRAFT], ['status' => CommissionStatement::APPROVED, 'total' => $statement->total_amount], $statement->salon_id, $approver);

            return $statement;
        });
    }

    /** Recomputes the totals from the attached lines and deductions (draft only). */
    private function total(CommissionStatement $statement): CommissionStatement
    {
        $sums = BarberCommission::query()->where('statement_id', $statement->id)->selectRaw('kind, sum(commission_amount) as total')->groupBy('kind')->pluck('total', 'kind');
        $deductions = (int) CommissionDeduction::query()->where('statement_id', $statement->id)->sum('amount');
        $services = (int) ($sums['service'] ?? 0);
        $products = (int) ($sums['product'] ?? 0);
        $tips = (int) ($sums['tip'] ?? 0);
        $statement->forceFill([
            'services_amount' => $services, 'products_amount' => $products, 'tips_amount' => $tips,
            'deductions_amount' => $deductions, 'total_amount' => $services + $products + $tips - $deductions,
        ])->save();

        return $statement;
    }

    private function draft(CommissionStatement $statement): CommissionStatement
    {
        $statement = CommissionStatement::query()->whereKey($statement->id)->lockForUpdate()->firstOrFail();
        if ($statement->isLocked()) {
            throw new AppException(ErrorCode::CommissionStatementLocked);
        }

        return $statement;
    }
}
