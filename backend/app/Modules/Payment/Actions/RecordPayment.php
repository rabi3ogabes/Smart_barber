<?php

namespace App\Modules\Payment\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Money\Money;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Enums\PaymentMethodType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Model;

/**
 * Records money received at the counter (cash, card terminal, wallet, other) as a succeeded payment.
 * Cash may be over-tendered: the change due is stored with it. Call inside the caller's transaction.
 */
final class RecordPayment
{
    public function __invoke(
        Model $payable,
        PaymentMethod $method,
        Money $amount,
        ?int $branchId,
        ?int $customerId,
        ?Model $receivedBy,
        ?Money $tendered = null,
        ?int $cashShiftId = null,
    ): Payment {
        if (! $method->is_active || ! $method->type->isImmediate()) {
            throw new AppException(ErrorCode::PaymentMethodInvalid);
        }
        if ($amount->isNegative() || $amount->isZero()) {
            throw new AppException(ErrorCode::PaymentAmountInvalid);
        }
        $change = null;
        if ($method->type === PaymentMethodType::Cash && $tendered !== null) {
            if ($tendered->minor() < $amount->minor()) {
                throw new AppException(ErrorCode::PaymentTenderedTooLow);
            }
            $change = $tendered->minus($amount)->minor();
        }

        $payment = Payment::query()->create([
            'branch_id' => $branchId,
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'customer_id' => $customerId,
            'payment_method_id' => $method->id,
            'kind' => PaymentKind::Payment,
            'amount' => $amount->minor(),
            'currency' => $amount->currency(),
            'status' => PaymentStatus::Succeeded,
            'provider' => $method->type === PaymentMethodType::CardTerminal ? 'terminal' : null,
            'tendered_amount' => $method->type === PaymentMethodType::Cash ? ($tendered ?? $amount)->minor() : null,
            'change_amount' => $method->type === PaymentMethodType::Cash ? ($change ?? 0) : null,
            'cash_shift_id' => $method->type === PaymentMethodType::Cash ? $cashShiftId : null,
            'received_by' => $receivedBy?->getKey(),
            'succeeded_at' => now(),
        ]);
        event(new PaymentSucceeded($payment));

        return $payment;
    }
}
