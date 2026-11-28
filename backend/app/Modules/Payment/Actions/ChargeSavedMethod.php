<?php

namespace App\Modules\Payment\Actions;

use App\Core\Contracts\RecurringPaymentGateway;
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

/**
 * Charges a saved payment method (a recurring membership renewal). Runs in a queued job (rule 9).
 * A pending payment is written with the provider reference; an immediate answer settles it now,
 * otherwise the provider's signed webhook does (ProcessGatewayWebhook), exactly like a checkout.
 */
final class ChargeSavedMethod
{
    public function __construct(private readonly SettlePayment $settle) {}

    public function __invoke(Model $payable, Money $amount, ?int $branchId, ?int $customerId, string $savedMethodRef, string $description): Payment
    {
        $gateway = Gateways::default();
        $method = PaymentMethod::query()->where('type', PaymentMethodType::Online->value)->where('is_active', true)->first();
        if (! $gateway instanceof RecurringPaymentGateway || $method === null || $amount->isZero() || $amount->isNegative()) {
            throw new AppException(ErrorCode::PaymentMethodInvalid);
        }
        $publicId = (string) Str::ulid();
        $charge = $gateway->chargeSaved($savedMethodRef, $amount, $description, ['payment' => $publicId]);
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
            'provider_ref' => $charge['reference'],
        ]);
        $payment->public_id = $publicId;
        $payment->save();
        if (in_array($charge['status'], ['succeeded', 'failed'], true)) {
            ($this->settle)($payment, $charge['status'], $charge['reference']);
        }

        return $payment->refresh();
    }
}
