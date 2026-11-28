<?php

namespace App\Modules\Pos\Support;

use App\Core\Money\Money;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;

/**
 * Daily sales from the ledgers (rule 10: numbers come from queries): sales, by payment method
 * (payments vs refunds), by barber (net of refunded units; tips separate) and the refunds
 * (credit notes) in the period. Dates are branch-local days.
 */
final class SalesReport
{
    /**
     * @param  list<int>|null  $branchIds  null = every branch
     * @return array{summary: array<string, Money|int>, by_method: list<array<string, mixed>>, by_barber: list<array{barber: array{id: string|null, name: array<string, string>|null}, services: Money, products: Money, tips: Money, lines: int}>, refunds: list<array<string, mixed>>}
     */
    public static function build(CarbonImmutable $from, CarbonImmutable $to, ?array $branchIds, string $currency): array
    {
        $m = fn (int $minor) => Money::ofMinor($minor, $currency);
        $scope = fn ($q) => $branchIds === null ? $q : $q->whereIn('branch_id', $branchIds);

        $orders = $scope(PosOrder::query())->whereNotNull('completed_at')->whereBetween('completed_at', [$from, $to])->get();
        $payments = $scope(Payment::query())->where('status', PaymentStatus::Succeeded->value)->whereBetween('succeeded_at', [$from, $to])->get();
        $methods = PaymentMethod::query()->get()->keyBy('id');

        $byMethod = $payments->groupBy('payment_method_id')->map(fn ($rows, $methodId) => [
            'method' => ['code' => $methods->get($methodId)?->code, 'name' => $methods->get($methodId)?->getTranslations('name')],
            'payments' => $m((int) $rows->where('amount', '>', 0)->sum('amount')),
            'refunds' => $m((int) -$rows->where('amount', '<', 0)->sum('amount')),
            'net' => $m((int) $rows->sum('amount')),
            'count' => $rows->where('amount', '>', 0)->count(),
        ])->values()->all();

        $items = PosOrderItem::query()->whereIn('pos_order_id', $orders->pluck('id'))->get();
        $barbers = Barber::withTrashed()->whereIn('id', $items->pluck('barber_id')->filter())->get()->keyBy('id');
        $net = fn (PosOrderItem $i) => $i->quantity === 0 ? 0 : intdiv($i->line_total * ($i->quantity - $i->refunded_quantity), $i->quantity);
        $byBarber = $items->whereNotNull('barber_id')->groupBy('barber_id')->map(fn ($rows, $barberId) => [
            'barber' => ['id' => $barbers->get($barberId)?->public_id, 'name' => $barbers->get($barberId)?->getTranslations('display_name')],
            'services' => $m((int) $rows->whereIn('type', [ItemType::Service, ItemType::Addon])->sum($net)),
            'products' => $m((int) $rows->where('type', ItemType::Product)->sum($net)),
            'tips' => $m((int) $rows->where('type', ItemType::Tip)->sum($net)),
            'lines' => (int) $rows->whereIn('type', [ItemType::Service, ItemType::Addon])->sum('quantity'),
        ])->sortByDesc(fn ($r) => $r['services']->minor())->values()->all();

        $creditNotes = $scope(Invoice::query())->where('kind', Invoice::CREDIT_NOTE)->whereBetween('issued_at', [$from, $to])->with('order', 'creditNoteOf')->orderByDesc('issued_at')->get();

        return [
            'summary' => [
                'orders' => $orders->count(),
                'sales' => $m((int) $orders->sum('total_amount')),
                'discounts' => $m((int) $orders->sum('discount_amount')),
                'tax' => $m((int) $orders->sum('tax_amount')),
                'tips' => $m((int) $orders->sum('tip_amount')),
                'refunds' => $m((int) -$payments->where('amount', '<', 0)->sum('amount')),
                'net_collected' => $m((int) $payments->sum('amount')),
            ],
            'by_method' => $byMethod,
            'by_barber' => $byBarber,
            'refunds' => $creditNotes->map(fn (Invoice $cn) => [
                'number' => $cn->number,
                'invoice' => $cn->creditNoteOf?->number,
                'order' => $cn->order?->public_id,
                'amount' => $m(-$cn->total_amount),
                'reason' => $cn->e_invoice_payload['reason'] ?? null,
                'at' => $cn->issued_at->toIso8601ZuluString(),
            ])->values()->all(),
        ];
    }
}
