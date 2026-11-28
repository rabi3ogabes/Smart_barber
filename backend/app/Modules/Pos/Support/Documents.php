<?php

namespace App\Modules\Pos\Support;

use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Customer\Models\Customer;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Pos\Models\PosOrderItem;
use App\Modules\Staff\Models\Barber;

/**
 * Issues tax invoices and credit notes with frozen snapshots. Call inside the checkout or refund
 * transaction (the number is gapless only if the invoice commits with it).
 */
final class Documents
{
    public function invoice(PosOrder $order): Invoice
    {
        $lines = $order->items()->get()->map(fn (PosOrderItem $i) => $this->line($i, $i->quantity, $i->unit_price, $i->discount_amount, $i->tax_amount, $i->line_total))->values()->all();

        return $this->issue($order, Invoice::INVOICE, null, $lines, [
            'subtotal' => $order->subtotal_amount, 'discount' => $order->discount_amount, 'tax' => $order->tax_amount,
            'tip' => $order->tip_amount, 'total' => $order->total_amount,
        ]);
    }

    /**
     * @param  list<array{item: PosOrderItem, quantity: int, amount: int, tax: int, discount: int}>  $refunded
     */
    public function creditNote(PosOrder $order, Invoice $original, array $refunded, string $reason): Invoice
    {
        $lines = [];
        $totals = ['subtotal' => 0, 'discount' => 0, 'tax' => 0, 'tip' => 0, 'total' => 0];
        foreach ($refunded as $r) {
            $i = $r['item'];
            $gross = $i->unit_price * $r['quantity'];
            $lines[] = $this->line($i, $r['quantity'], $i->unit_price, -$r['discount'], -$r['tax'], -$r['amount']);
            if ($i->type->value === 'tip') {
                $totals['tip'] -= $r['amount'];
            } else {
                $totals['subtotal'] -= $gross;
            }
            $totals['discount'] -= $r['discount'];
            $totals['tax'] -= $r['tax'];
            $totals['total'] -= $r['amount'];
        }

        return $this->issue($order, Invoice::CREDIT_NOTE, $original, $lines, $totals, $reason);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  array{subtotal: int, discount: int, tax: int, tip: int, total: int}  $totals
     */
    private function issue(PosOrder $order, string $kind, ?Invoice $original, array $lines, array $totals, ?string $reason = null): Invoice
    {
        $salon = Salon::query()->findOrFail($order->salon_id);
        $branch = Branch::query()->findOrFail($order->branch_id);
        $year = (int) now($branch->timezone)->format('Y');
        $number = InvoiceNumbers::next($salon->id, $kind, $year);
        $customer = $order->customer_id !== null ? Customer::withTrashed()->find($order->customer_id) : null;

        return Invoice::query()->create([
            'branch_id' => $branch->id,
            'pos_order_id' => $order->id,
            'kind' => $kind,
            'credit_note_of_id' => $original?->id,
            'year' => $year,
            'sequence' => $number['sequence'],
            'number' => $number['number'],
            'issued_at' => now(),
            'seller_snapshot' => [
                'name' => $salon->getTranslations('name'),
                'legal_name' => $salon->legal_name,
                'tax_number' => $salon->tax_number,
                'branch' => $branch->getTranslations('name'),
                'address' => $branch->getTranslations('address'),
                'phone' => $branch->phone ?? $salon->contact_phone,
                'email' => $salon->contact_email,
                'timezone' => $branch->timezone,
                'tax_rate_bp' => (int) $salon->tax_rate_bp,
                'prices_include_tax' => (bool) $salon->prices_include_tax,
            ],
            'customer_snapshot' => $customer === null ? null : ['name' => $customer->name, 'phone' => $customer->phone],
            'lines_snapshot' => $lines,
            'subtotal_amount' => $totals['subtotal'],
            'discount_amount' => $totals['discount'],
            'tax_amount' => $totals['tax'],
            'tip_amount' => $totals['tip'],
            'total_amount' => $totals['total'],
            'currency' => $order->currency,
            // E-invoicing placeholder: the QR currently encodes the public invoice link; a tax authority
            // payload (e.g. a signed TLV) will be stored here when Qatar's e-invoicing applies.
            'e_invoice_payload' => ['standard' => 'placeholder', 'reason' => $reason],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function line(PosOrderItem $i, int $quantity, int $unitPrice, int $discount, int $tax, int $total): array
    {
        $barber = $i->barber_id !== null ? Barber::withTrashed()->find($i->barber_id) : null;

        return [
            'type' => $i->type->value,
            'name' => $i->getTranslations('name'),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount' => $discount,
            'tax_rate_bp' => $i->tax_rate_bp,
            'tax' => $tax,
            'total' => $total,
            'barber' => $barber?->getTranslations('display_name'),
        ];
    }
}
