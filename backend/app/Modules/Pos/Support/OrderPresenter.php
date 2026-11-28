<?php

namespace App\Modules\Pos\Support;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Enums\OrderStatus;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderDiscount;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Staff\Models\Barber;

/**
 * A POS order as the dashboard and staff app see it. Amounts are Money objects computed by the
 * server; `can` lists what this user may do with it now.
 */
final class OrderPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function present(PosOrder $o, User $viewer): array
    {
        $m = fn (int $minor) => $o->money($minor);
        $items = $o->items()->get();
        $barbers = Barber::withTrashed()->whereIn('id', $items->pluck('barber_id')->filter())->get()->keyBy('id');
        $customer = $o->customer_id !== null ? Customer::withTrashed()->find($o->customer_id) : null;
        $payments = Payment::query()->where('payable_type', $o->getMorphClass())->where('payable_id', $o->id)->orderBy('id')->get();
        $methods = PaymentMethod::query()->whereIn('id', $payments->pluck('payment_method_id'))->get()->keyBy('id');
        $branch = fn (string $p) => Access::allowsInBranches($viewer, $p, [$o->branch_id]);
        $draft = $o->status === OrderStatus::Draft;
        $canContact = Access::scope($viewer, 'customer.contact.view') !== null;

        return [
            'id' => $o->public_id,
            'status' => $o->status->value,
            'booking' => $o->booking?->public_id,
            'customer' => $customer === null ? null : [
                'id' => $customer->public_id,
                'name' => $customer->name,
                'phone' => $canContact ? $customer->phone : $customer->maskedPhone(),
                'balance_owed' => $m($customer->balanceOwed()),
            ],
            'items' => $items->map(fn (PosOrderItem $i) => [
                'id' => $i->id,
                'type' => $i->type->value,
                'name' => $i->getTranslations('name'),
                'quantity' => $i->quantity,
                'unit_price' => $m($i->unit_price),
                'discount' => $m($i->discount_amount),
                'tax' => $m($i->tax_amount),
                'tax_rate_bp' => $i->tax_rate_bp,
                'total' => $m($i->line_total),
                'barber' => $i->barber_id !== null && $barbers->has($i->barber_id) ? ['id' => $barbers[$i->barber_id]->public_id, 'name' => $barbers[$i->barber_id]->getTranslations('display_name')] : null,
                'refunded_quantity' => $i->refunded_quantity,
            ])->values(),
            'discounts' => $o->discounts()->get()->map(fn (PosOrderDiscount $d) => [
                'id' => $d->id, 'item' => $d->pos_order_item_id, 'source' => $d->source, 'calc' => $d->calc, 'value' => $d->value, 'amount' => $m($d->amount), 'reason' => $d->reason,
                'approved' => $d->approved_by !== null,
            ])->values(),
            'totals' => [
                'subtotal' => $m($o->subtotal_amount), 'discount' => $m($o->discount_amount), 'tax' => $m($o->tax_amount),
                'tip' => $m($o->tip_amount), 'total' => $m($o->total_amount), 'paid' => $m($o->paid_amount),
                'refunded' => $m($o->refunded_amount), 'due' => $m($draft ? $o->dueAmount() : 0),
            ],
            'payments' => $payments->map(fn (Payment $p) => [
                'id' => $p->public_id,
                'kind' => $p->kind->value,
                'status' => $p->status->value,
                'method' => ['code' => $methods->get($p->payment_method_id)?->code, 'name' => $methods->get($p->payment_method_id)?->getTranslations('name'), 'type' => $methods->get($p->payment_method_id)?->type->value],
                'amount' => $m($p->amount),
                'tendered' => $p->tendered_amount !== null ? $m($p->tendered_amount) : null,
                'change' => $p->change_amount !== null ? $m($p->change_amount) : null,
                'at' => ($p->succeeded_at ?? $p->created_at)->toIso8601ZuluString(),
            ])->values(),
            'invoices' => $o->invoices()->get()->map(fn (Invoice $inv) => [
                'id' => $inv->public_id, 'number' => $inv->number, 'kind' => $inv->kind, 'total' => $m($inv->total_amount),
            ])->values(),
            'completed_at' => $o->completed_at?->toIso8601ZuluString(),
            'created_at' => $o->created_at->toIso8601ZuluString(),
            'can' => [
                'edit' => $draft && $branch('pos.access'),
                'discount' => $draft && $branch('pos.discount.apply'),
                'complete' => $draft && $branch('payment.take'),
                'void' => $draft && $branch('pos.order.void'),
                'refund' => in_array($o->status, [OrderStatus::Completed, OrderStatus::PartiallyRefunded], true) && $branch('payment.refund'),
                'balance_due' => $draft && $customer !== null && $customer->balanceOwed() > 0 && ! $items->contains('type', ItemType::Due),
            ],
        ];
    }
}
