<?php

namespace App\Modules\Billing\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Contracts\NotificationChannel;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\BillingCredit;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Support\InvoiceNumbers;
use App\Modules\Billing\Support\PlatformSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Issues platform invoices (ADR-019). Order of the sums: lines → coupon discount (subscription and
 * renewal invoices only) → tax → account credit. An invoice that nets to zero is paid at once.
 * Issued invoices never change (model guard); a mistake is voided and reissued.
 */
final class Invoicing
{
    public function __construct(private readonly NotificationChannel $notify) {}

    /**
     * @param  list<array{description: array<string, string>, amount: int}>  $lines
     */
    public function issue(int $salonId, ?SalonSubscription $sub, string $reason, array $lines, string $currency, ?CarbonInterface $periodStart = null, ?CarbonInterface $periodEnd = null): PlatformInvoice
    {
        return DB::transaction(function () use ($salonId, $sub, $reason, $lines, $currency, $periodStart, $periodEnd) {
            // Serialise per salon: credit balance and coupon use are read and spent here.
            Salon::query()->whereKey($salonId)->lockForUpdate()->first();
            $subtotal = array_sum(array_map(fn (array $l) => $l['amount'], $lines));
            $discount = 0;
            if ($sub !== null && in_array($reason, ['subscription', 'renewal'], true)) {
                $discount = $this->couponDiscount($sub, $subtotal, $currency);
            }
            $taxable = max(0, $subtotal - $discount);
            $rate = (int) PlatformSettings::get('billing.tax_rate_bp');
            $tax = intdiv($taxable * $rate + 5000, 10000);
            $gross = $taxable + $tax;
            $credit = min(max(0, BillingCredit::balance($salonId)), $gross);
            $total = $gross - $credit;
            $now = now();

            $invoice = PlatformInvoice::query()->forceCreate([
                'number' => InvoiceNumbers::next((int) $now->format('Y')),
                'salon_id' => $salonId, 'subscription_id' => $sub?->id, 'reason' => $reason,
                'status' => $total === 0 ? PlatformInvoice::PAID : PlatformInvoice::OPEN,
                'lines' => $lines, 'subtotal_amount' => $subtotal, 'discount_amount' => $discount, 'credit_applied_amount' => $credit,
                'tax_rate_bp' => $rate, 'tax_amount' => $tax, 'total_amount' => $total, 'currency' => $currency,
                'period_start' => $periodStart, 'period_end' => $periodEnd, 'issued_at' => $now,
                'due_at' => $now->copy()->addDays((int) PlatformSettings::get('billing.invoice_due_days')),
                'paid_at' => $total === 0 ? $now : null,
            ]);
            if ($credit > 0) {
                BillingCredit::query()->forceCreate(['salon_id' => $salonId, 'amount' => -$credit, 'currency' => $currency, 'reason' => 'applied', 'invoice_id' => $invoice->id]);
            }
            AuditLogger::record('billing.invoice_issued', $invoice, new: ['number' => $invoice->number, 'total' => $total, 'reason' => $reason], salonId: $salonId);
            if ($total > 0) {
                $salon = Salon::query()->findOrFail($salonId);
                $this->notify->notify($salon, 'billing.invoice_issued', [
                    'number' => $invoice->number, 'amount' => Money::ofMinor($total, $currency)->format(),
                    'due_date' => $invoice->due_at->setTimezone($salon->timezone ?: 'Asia/Qatar')->format('Y-m-d'), 'dedupe' => 'invoice:'.$invoice->number,
                ]);
            }

            return $invoice;
        });
    }

    public function void(PlatformInvoice $invoice, string $reason): PlatformInvoice
    {
        return DB::transaction(function () use ($invoice, $reason) {
            $invoice = PlatformInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->status !== PlatformInvoice::OPEN) {
                throw new AppException(ErrorCode::InvoiceNotPayable);
            }
            $invoice->forceFill(['status' => PlatformInvoice::VOID, 'voided_at' => now(), 'void_reason' => $reason])->save();
            if ($invoice->credit_applied_amount > 0) {
                // The credit it used goes back to the salon (a new ledger row, never an edit).
                BillingCredit::query()->forceCreate(['salon_id' => $invoice->salon_id, 'amount' => $invoice->credit_applied_amount, 'currency' => $invoice->currency,
                    'reason' => 'void', 'invoice_id' => $invoice->id]);
            }
            AuditLogger::record('billing.invoice_voided', $invoice, ['status' => 'open'], ['status' => 'void', 'reason' => $reason], $invoice->salon_id);

            return $invoice;
        });
    }

    /** The coupon's discount on this invoice, and its bookkeeping (a one-time coupon is used up). */
    private function couponDiscount(SalonSubscription $sub, int $subtotal, string $currency): int
    {
        $coupon = $sub->coupon_id === null ? null : Coupon::query()->find($sub->coupon_id);
        if ($coupon === null || $subtotal <= 0) {
            return 0;
        }
        if ($coupon->duration === 'repeating' && $sub->coupon_ends_at !== null && now()->greaterThanOrEqualTo($sub->coupon_ends_at)) {
            $sub->forceFill(['coupon_id' => null, 'coupon_ends_at' => null])->save();

            return 0;
        }
        if ($coupon->calc === 'fixed' && $coupon->currency !== null && $coupon->currency !== $currency) {
            return 0;
        }
        $discount = $coupon->discountOn($subtotal);
        if ($coupon->duration === 'once') {
            $sub->forceFill(['coupon_id' => null])->save();
        }

        return $discount;
    }
}
