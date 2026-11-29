<?php

namespace App\Modules\Pos\Support;

use App\Core\Money\Money;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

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

        // Aggregated in SQL (Phase 15 audit, PERF-01: the report used to load every line of the period
        // into PHP — 12 s for a busy salon's month). Same rounding: a line's net is
        // line_total × (qty − refunded) ÷ qty truncated per line, as intdiv() did.
        $orderQuery = fn () => $scope(PosOrder::query())->whereNotNull('completed_at')->whereBetween('completed_at', [$from, $to]);
        $totals = $orderQuery()->toBase()->selectRaw('COUNT(*) AS n, COALESCE(SUM(total_amount),0) AS sales, COALESCE(SUM(discount_amount),0) AS discounts, COALESCE(SUM(tax_amount),0) AS tax, COALESCE(SUM(tip_amount),0) AS tips')->first();
        $paymentRows = $scope(Payment::query())->where('status', PaymentStatus::Succeeded->value)->whereBetween('succeeded_at', [$from, $to])->toBase()
            ->selectRaw('payment_method_id, COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END),0) AS paid, COALESCE(SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END),0) AS refunded, COALESCE(SUM(amount),0) AS net, SUM(CASE WHEN amount > 0 THEN 1 ELSE 0 END) AS cnt')
            ->groupBy('payment_method_id')->get();
        $methods = PaymentMethod::query()->get()->keyBy('id');

        $byMethod = $paymentRows->map(fn ($r) => [
            'method' => ['code' => $methods->get($r->payment_method_id)?->code, 'name' => $methods->get($r->payment_method_id)?->getTranslations('name')],
            'payments' => $m((int) $r->paid),
            'refunds' => $m((int) $r->refunded),
            'net' => $m((int) $r->net),
            'count' => (int) $r->cnt,
        ])->values()->all();

        $net = 'CASE WHEN i.quantity = 0 THEN 0 ELSE (i.line_total * (i.quantity - i.refunded_quantity)) DIV i.quantity END';
        $types = fn (array $t) => "'".implode("','", array_map(fn (ItemType $x) => $x->value, $t))."'";
        $barberRows = DB::table('pos_order_items as i') // explicit salon filter below (aliased table)
            ->joinSub($orderQuery()->toBase()->select('id'), 'o', 'o.id', '=', 'i.pos_order_id')
            ->where('i.salon_id', Tenancy::id())->whereNotNull('i.barber_id')
            ->selectRaw('i.barber_id, '
                ."COALESCE(SUM(CASE WHEN i.type IN ({$types([ItemType::Service, ItemType::Addon])}) THEN {$net} ELSE 0 END),0) AS services, "
                ."COALESCE(SUM(CASE WHEN i.type = '".ItemType::Product->value."' THEN {$net} ELSE 0 END),0) AS products, "
                ."COALESCE(SUM(CASE WHEN i.type = '".ItemType::Tip->value."' THEN {$net} ELSE 0 END),0) AS tips, "
                ."COALESCE(SUM(CASE WHEN i.type IN ({$types([ItemType::Service, ItemType::Addon])}) THEN i.quantity ELSE 0 END),0) AS line_count")
            ->groupBy('i.barber_id')->get();
        $barbers = Barber::withTrashed()->whereIn('id', $barberRows->pluck('barber_id'))->get()->keyBy('id');
        $byBarber = $barberRows->map(fn ($r) => [
            'barber' => ['id' => $barbers->get($r->barber_id)?->public_id, 'name' => $barbers->get($r->barber_id)?->getTranslations('display_name')],
            'services' => $m((int) $r->services),
            'products' => $m((int) $r->products),
            'tips' => $m((int) $r->tips),
            'lines' => (int) $r->line_count,
        ])->sortByDesc(fn ($r) => $r['services']->minor())->values()->all();

        $creditNotes = $scope(Invoice::query())->where('kind', Invoice::CREDIT_NOTE)->whereBetween('issued_at', [$from, $to])->with('order', 'creditNoteOf')->orderByDesc('issued_at')->get();

        return [
            'summary' => [
                'orders' => (int) $totals->n,
                'sales' => $m((int) $totals->sales),
                'discounts' => $m((int) $totals->discounts),
                'tax' => $m((int) $totals->tax),
                'tips' => $m((int) $totals->tips),
                'refunds' => $m((int) $paymentRows->sum('refunded')),
                'net_collected' => $m((int) $paymentRows->sum('net')),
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
