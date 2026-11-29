<?php

namespace App\Modules\Pos\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Booking\Actions\ChangeBookingStatus;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerDue;
use App\Modules\Payment\Actions\RecordPayment;
use App\Modules\Payment\Enums\PaymentMethodType;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Events\PosOrderCompleted;
use App\Modules\Pos\Events\PosOrderCompleting;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Pos\Support\Documents;
use App\Modules\Pos\Support\OrderCalculator;
use App\Modules\Pos\Support\OrderLock;
use App\Modules\Pos\Support\PosStock;
use Illuminate\Support\Facades\DB;

/**
 * Checkout, in ONE transaction with the order locked:
 *  1. re-price the draft (server totals only);
 *  2. the payments (split across methods) must add up exactly to what is still due after any online
 *     payment already received; cash may be over-tendered — the change is recorded;
 *  3. any cash needs the branch's open shift, which the payment and order are linked to;
 *  4. record the payments, freeze the order, settle a balance-due line in the dues ledger;
 *  5. move the booking to completed when checkout ends the visit;
 *  6. let modules fulfil what was sold (PosOrderCompleting — a membership), then issue the invoice.
 * The route requires an Idempotency-Key, so a retried checkout returns the first result.
 */
final class CompletePosOrder
{
    public function __construct(
        private readonly OrderCalculator $calculator,
        private readonly RecordPayment $record,
        private readonly Documents $documents,
        private readonly ChangeBookingStatus $bookings,
        private readonly PosStock $stock,
    ) {}

    /**
     * @param  list<array{method: string, amount: int, tendered?: int|null}>  $payments
     */
    public function __invoke(PosOrder $order, ?User $actor, array $payments): PosOrder
    {
        $completed = DB::transaction(function () use ($order, $actor, $payments) {
            $order = OrderLock::draft($order);
            // Lock order: order → customer → (payments) → invoice sequence. Taking the customer row
            // first stops two checkouts of one customer deadlocking on its foreign-key locks.
            if ($order->customer_id !== null) {
                Customer::query()->whereKey($order->customer_id)->lockForUpdate()->first();
            }
            $this->calculator->recalculate($order);
            $items = $order->items()->get();
            if ($items->isEmpty()) {
                throw new AppException(ErrorCode::PosOrderEmpty);
            }

            $alreadyPaid = (int) Payment::query()->where('payable_type', $order->getMorphClass())->where('payable_id', $order->id)
                ->where('status', PaymentStatus::Succeeded->value)->sum('amount');
            $due = max(0, $order->total_amount - $alreadyPaid);
            if (array_sum(array_column($payments, 'amount')) !== $due) {
                throw new AppException(ErrorCode::PaymentsDoNotCoverTotal, data: ['due' => $order->money($due)]);
            }

            $methods = PaymentMethod::query()->whereIn('code', array_column($payments, 'method'))->get()->keyBy('code');
            $shift = null;
            foreach ($payments as $p) {
                $method = $methods->get($p['method']);
                if ($method === null) {
                    throw new AppException(ErrorCode::PaymentMethodInvalid);
                }
                if ($method->type === PaymentMethodType::Cash) {
                    $shift ??= CashShift::query()->where('branch_id', $order->branch_id)->where('status', 'open')->first()
                        ?? throw new AppException(ErrorCode::CashShiftRequired);
                }
            }

            foreach ($payments as $p) {
                $method = $methods->get($p['method']);
                $tendered = isset($p['tendered']) ? $order->money((int) $p['tendered']) : null;
                ($this->record)($order, $method, $order->money((int) $p['amount']), $order->branch_id, $order->customer_id, $actor, $tendered, $shift?->id);
            }

            $order->forceFill([
                'status' => OrderStatus::Completed,
                'paid_amount' => $alreadyPaid + $due,
                'cash_shift_id' => $shift?->id,
                'completed_by' => $actor !== null ? $actor->id : $order->opened_by,
                'completed_at' => now(),
            ])->save();

            $this->settleDues($order, $items->where('type', ItemType::Due), $actor);
            if ($order->customer_id !== null) {
                // Cached lifetime spend (rule 4: a derived cache); tips are the barber's, not spend.
                Customer::query()->whereKey($order->customer_id)->increment('total_spent_amount', $order->total_amount - $order->tip_amount);
            }
            $this->completeBooking($order, $actor);
            $this->stock->sold($order, $items, $actor);
            event(new PosOrderCompleting($order));
            $this->documents->invoice($order);

            return $order;
        }, attempts: 3);
        event(new PosOrderCompleted($completed));

        return $completed;
    }

    /**
     * @param  iterable<PosOrderItem>  $dueLines
     */
    private function settleDues(PosOrder $order, iterable $dueLines, ?User $actor): void
    {
        foreach ($dueLines as $line) {
            CustomerDue::query()->create([
                'customer_id' => $order->customer_id,
                'type' => 'settlement',
                'amount' => -$line->line_total,
                'currency' => $order->currency,
                'reason' => 'POS '.$order->public_id,
                'actor_type' => $actor?->getMorphClass(),
                'actor_id' => $actor?->getKey(),
            ]);
        }
    }

    /** Checkout ends the visit: walk the booking forward to completed when it is still active. */
    private function completeBooking(PosOrder $order, ?User $actor): void
    {
        $booking = $order->booking_id !== null ? Booking::query()->find($order->booking_id) : null;
        if ($booking === null) {
            return;
        }
        if ($booking->status === BookingStatus::Confirmed) {
            $booking = $this->bookings->markArrived($booking, $actor);
        }
        if ($booking->status === BookingStatus::Arrived) {
            $booking = $this->bookings->startService($booking, $actor);
        }
        if ($booking->status === BookingStatus::InService) {
            $this->bookings->complete($booking, $actor);
        }
    }
}
