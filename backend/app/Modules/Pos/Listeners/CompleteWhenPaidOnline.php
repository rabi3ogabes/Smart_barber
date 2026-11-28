<?php

namespace App\Modules\Pos\Listeners;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Payment\Models\Payment;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\PosOrder;
use Illuminate\Support\Facades\DB;

/**
 * An online payment for a POS draft succeeded (webhook): update the paid cache and, once the draft is
 * fully paid, complete it with no further payments.
 */
final class CompleteWhenPaidOnline
{
    public function __construct(private readonly CompletePosOrder $complete) {}

    public function handle(PaymentSucceeded $event): void
    {
        $payment = $event->payment;
        if ($payment->kind !== PaymentKind::Payment || $payment->payable_type !== (new PosOrder)->getMorphClass() || $payment->provider === null || $payment->provider === 'terminal') {
            return;
        }
        // Dispatched after commit, outside any request tenant: work inside the payment's salon.
        $salon = Salon::query()->find($payment->salon_id);
        if ($salon !== null) {
            Tenancy::runAs($salon, fn () => $this->settle($payment));
        }
    }

    private function settle(Payment $payment): void
    {
        $order = PosOrder::query()->find($payment->payable_id);
        if ($order === null || $order->status !== OrderStatus::Draft) {
            return;
        }
        $paid = (int) Payment::query()->where('payable_type', $order->getMorphClass())->where('payable_id', $order->id)
            ->where('status', PaymentStatus::Succeeded->value)->sum('amount');
        DB::table('pos_orders')->where('id', $order->id)->update(['paid_amount' => $paid]);
        if ($paid >= $order->total_amount) {
            ($this->complete)($order->refresh(), null, []);
        }
    }
}
