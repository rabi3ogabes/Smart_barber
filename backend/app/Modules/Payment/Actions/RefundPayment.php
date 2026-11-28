<?php

namespace App\Modules\Payment\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Enums\PaymentMethodType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Events\PaymentRefunded;
use App\Modules\Payment\Jobs\SendGatewayRefund;
use App\Modules\Payment\Models\Payment;
use Illuminate\Database\Eloquent\Model;

/**
 * A refund is a NEW negative payment linked to the original; the original is never touched.
 * Counter methods refund at once (cash leaves the drawer of the given shift). Online refunds start
 * pending and are sent to the provider by a queued job (rule 9). Call inside the caller's
 * transaction, with the original payment locked.
 */
final class RefundPayment
{
    public function __invoke(Payment $original, int $amountMinor, ?Model $actor, string $reason, ?int $cashShiftId = null): Payment
    {
        if ($original->kind !== PaymentKind::Payment || $original->status !== PaymentStatus::Succeeded) {
            throw new AppException(ErrorCode::RefundNotAllowed);
        }
        if ($amountMinor <= 0 || $amountMinor > $original->refundable()) {
            throw new AppException(ErrorCode::RefundExceedsPayment);
        }
        $method = $original->method;
        $online = $method->type === PaymentMethodType::Online;

        $refund = Payment::query()->create([
            'branch_id' => $original->branch_id,
            'payable_type' => $original->payable_type,
            'payable_id' => $original->payable_id,
            'customer_id' => $original->customer_id,
            'payment_method_id' => $original->payment_method_id,
            'kind' => PaymentKind::Refund,
            'refund_of_payment_id' => $original->id,
            'amount' => -$amountMinor,
            'currency' => $original->currency,
            'status' => $online ? PaymentStatus::Pending : PaymentStatus::Succeeded,
            'provider' => $online ? $original->provider : ($method->type === PaymentMethodType::CardTerminal ? 'terminal' : null),
            'cash_shift_id' => $method->type === PaymentMethodType::Cash ? $cashShiftId : null,
            'received_by' => $actor?->getKey(),
            'meta' => ['reason' => $reason],
            'succeeded_at' => $online ? null : now(),
        ]);

        if ($online) {
            SendGatewayRefund::dispatch($refund->id)->afterCommit();
        } else {
            event(new PaymentRefunded($refund));
        }

        return $refund;
    }
}
