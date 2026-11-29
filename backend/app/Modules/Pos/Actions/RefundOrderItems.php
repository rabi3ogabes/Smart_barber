<?php

namespace App\Modules\Pos\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Payment\Actions\RefundPayment;
use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Enums\PaymentMethodType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Events\PosOrderRefunded;
use App\Modules\Pos\Events\PosOrderRefunding;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\Documents;
use App\Modules\Pos\Support\PosStock;
use Illuminate\Support\Facades\DB;

/**
 * Refunds some units of some lines of a completed sale. Nothing on the sale is rewritten:
 *  - each unit's refund is its exact share of the line total (and of its tax and discount),
 *    allocated so refunding every unit returns the line total to the minor unit;
 *  - the money goes back as NEW negative payments on the chosen method, linked to that method's
 *    original payments (cash comes out of the open shift; online refunds are queued to the provider);
 *  - a credit note (its own gapless sequence) records it; the order's refund caches and status update.
 */
final class RefundOrderItems
{
    public function __construct(private readonly RefundPayment $refund, private readonly Documents $documents, private readonly PosStock $stock) {}

    /**
     * @param  list<array{item: PosOrderItem, quantity: int}>  $lines
     */
    public function __invoke(PosOrder $order, User $actor, array $lines, string $methodCode, string $reason): PosOrder
    {
        $refunded = DB::transaction(function () use ($order, $actor, $lines, $methodCode, $reason) {
            $order = PosOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->status, [OrderStatus::Completed, OrderStatus::PartiallyRefunded], true)) {
                throw new AppException(ErrorCode::PosOrderNotCompleted);
            }
            if ($lines === []) {
                throw new AppException(ErrorCode::RefundQuantityInvalid);
            }

            $parts = [];
            $amount = 0;
            foreach ($lines as $l) {
                /** @var PosOrderItem $item */
                $item = PosOrderItem::query()->whereKey($l['item']->id)->lockForUpdate()->firstOrFail();
                $qty = $l['quantity'];
                if ($item->pos_order_id !== $order->id || $qty < 1 || $item->refunded_quantity + $qty > $item->quantity) {
                    throw new AppException(ErrorCode::RefundQuantityInvalid);
                }
                $share = fn (int $total) => array_sum(array_slice($this->perUnit($total, $item->quantity), $item->refunded_quantity, $qty));
                $part = ['item' => $item, 'quantity' => $qty, 'amount' => $share($item->line_total), 'tax' => $share($item->tax_amount), 'discount' => $share($item->discount_amount)];
                $parts[] = $part;
                $amount += $part['amount'];
                $item->forceFill(['refunded_quantity' => $item->refunded_quantity + $qty])->save();
            }

            $this->refundMoney($order, $actor, $methodCode, $amount, $reason);
            $this->stock->returned($order, $parts, $actor);

            $refundedTotal = $order->refunded_amount + $amount;
            $order->forceFill([
                'refunded_amount' => $refundedTotal,
                'status' => $refundedTotal >= $order->total_amount ? OrderStatus::Refunded : OrderStatus::PartiallyRefunded,
            ])->save();

            $original = Invoice::query()->where('pos_order_id', $order->id)->where('kind', Invoice::INVOICE)->firstOrFail();
            $this->documents->creditNote($order, $original, $parts, $reason);
            event(new PosOrderRefunding($order, $parts));

            return $order;
        }, attempts: 3);
        event(new PosOrderRefunded($refunded));

        return $refunded;
    }

    private function refundMoney(PosOrder $order, User $actor, string $methodCode, int $amount, string $reason): void
    {
        if ($amount <= 0) {
            return;
        }
        $method = PaymentMethod::query()->where('code', $methodCode)->first() ?? throw new AppException(ErrorCode::PaymentMethodInvalid);
        $originals = Payment::query()->where('payable_type', $order->getMorphClass())->where('payable_id', $order->id)
            ->where('kind', PaymentKind::Payment->value)->where('status', PaymentStatus::Succeeded->value)
            ->where('payment_method_id', $method->id)->orderBy('id')->lockForUpdate()->get();
        if ($originals->sum(fn (Payment $p) => $p->refundable()) < $amount) {
            throw new AppException(ErrorCode::RefundExceedsPayment);
        }
        $shiftId = null;
        if ($method->type === PaymentMethodType::Cash) {
            $shiftId = CashShift::query()->where('branch_id', $order->branch_id)->where('status', 'open')->value('id')
                ?? throw new AppException(ErrorCode::CashShiftRequired);
        }
        $left = $amount;
        foreach ($originals as $payment) {
            $take = min($left, $payment->refundable());
            if ($take > 0) {
                ($this->refund)($payment, $take, $actor, $reason, $shiftId);
                $left -= $take;
            }
            if ($left === 0) {
                break;
            }
        }
    }

    /**
     * A line total split into equal units; leftover minor units go to the first units.
     *
     * @return list<int>
     */
    private function perUnit(int $total, int $quantity): array
    {
        $base = intdiv($total, $quantity);
        $left = $total - $base * $quantity;

        return array_map(fn (int $i) => $base + ($i < $left ? 1 : 0), range(0, $quantity - 1));
    }
}
