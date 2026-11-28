<?php

namespace App\Modules\Payment\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Money\Money;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Enums\PaymentMethodType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Payment\Support\Gateways;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * A payment link for an online method: a pending payment plus the provider's hosted checkout. The
 * payment settles only when the provider's signed webhook says so (ProcessGatewayWebhook).
 * Creating the checkout is the one gateway call made in the request, because the customer needs the
 * link now; it has a short timeout and nothing is written if it fails.
 */
final class StartOnlinePayment
{
    /**
     * @return array{payment: Payment, redirect_url: string}
     */
    public function __invoke(Model $payable, PaymentMethod $method, Money $amount, ?int $branchId, ?int $customerId, ?Model $actor, string $description, string $returnUrl): array
    {
        $gateway = Gateways::default();
        if ($method->type !== PaymentMethodType::Online || ! $method->is_active || $gateway === null) {
            throw new AppException(ErrorCode::PaymentMethodInvalid);
        }
        if ($amount->isNegative() || $amount->isZero()) {
            throw new AppException(ErrorCode::PaymentAmountInvalid);
        }

        $payment = new Payment([
            'branch_id' => $branchId,
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'customer_id' => $customerId,
            'payment_method_id' => $method->id,
            'kind' => PaymentKind::Payment,
            'amount' => $amount->minor(),
            'currency' => $amount->currency(),
            'status' => PaymentStatus::Pending,
            'provider' => $gateway->name(),
            'received_by' => $actor?->getKey(),
        ]);
        $payment->public_id = (string) Str::ulid();

        try {
            $checkout = $gateway->createCheckout($amount, $description, $returnUrl, route('api.webhooks.payments', ['provider' => $gateway->name()]), [
                'payment' => $payment->public_id,
                'order' => (string) $payable->getAttribute('public_id'),
            ]);
        } catch (Throwable $e) {
            report($e);
            throw new AppException(ErrorCode::PaymentGatewayUnavailable);
        }

        $payment->provider_ref = $checkout['reference'];
        $payment->meta = ['checkout_url' => $checkout['redirect_url']];
        $payment->save();

        return ['payment' => $payment, 'redirect_url' => $checkout['redirect_url']];
    }
}
