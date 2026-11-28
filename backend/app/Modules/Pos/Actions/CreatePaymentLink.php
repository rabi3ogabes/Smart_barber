<?php

namespace App\Modules\Pos\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Payment\Actions\StartOnlinePayment;
use App\Modules\Payment\Enums\PaymentMethodType;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use Illuminate\Support\Facades\DB;

/**
 * "Pay by link": a hosted checkout for what is still due on a draft. The order stays a draft; when the
 * provider's webhook confirms the payment, CompleteWhenPaidOnline closes the sale.
 *
 * @return array{payment: string, url: string}
 */
final class CreatePaymentLink
{
    public function __construct(private readonly StartOnlinePayment $start, private readonly OrderCalculator $calculator) {}

    /**
     * @return array{payment: string, url: string}
     */
    public function __invoke(PosOrder $order, User $actor, string $returnUrl): array
    {
        $order = DB::transaction(fn () => $this->calculator->recalculate(OrderLock::draft($order)));
        $method = PaymentMethod::query()->where('type', PaymentMethodType::Online->value)->where('is_active', true)->first()
            ?? throw new AppException(ErrorCode::PaymentMethodInvalid);
        if ($order->dueAmount() <= 0) {
            throw new AppException(ErrorCode::PaymentAmountInvalid);
        }
        $result = ($this->start)($order, $method, $order->money($order->dueAmount()), $order->branch_id, $order->customer_id, $actor,
            'Order '.$order->public_id, $returnUrl);

        return ['payment' => $result['payment']->public_id, 'url' => $result['redirect_url']];
    }
}
