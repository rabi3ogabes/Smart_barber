<?php

namespace App\Modules\Billing\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Contracts\NotificationChannel;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Money\Money;
use App\Core\Payments\GatewayWebhook;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\PlatformPayment;
use App\Modules\Payment\Support\Gateways;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Paying platform invoices (ADR-019): a hosted checkout link through the payment gateway (settled
 * only by its signed webhook), or a bank transfer the Super Admin records. Like the salon's own
 * online payments (ADR-011), creating the checkout is the one gateway call made in the request: the
 * owner needs the link now.
 */
final class PlatformPayments
{
    public function __construct(private readonly Subscriptions $subscriptions, private readonly NotificationChannel $notify) {}

    /** @return array{payment: PlatformPayment, redirect_url: string} */
    public function checkout(PlatformInvoice $invoice, string $returnUrl): array
    {
        if ($invoice->status !== PlatformInvoice::OPEN || $invoice->total_amount <= 0) {
            throw new AppException(ErrorCode::InvoiceNotPayable);
        }
        $gateway = Gateways::default() ?? throw new AppException(ErrorCode::PaymentGatewayUnavailable);
        try {
            $checkout = $gateway->createCheckout(Money::ofMinor($invoice->total_amount, $invoice->currency), "Smart Barber {$invoice->number}", $returnUrl,
                route('api.webhooks.payments', ['provider' => $gateway->name()]), ['platform_invoice' => $invoice->public_id]);
        } catch (Throwable $e) {
            report($e);
            throw new AppException(ErrorCode::PaymentGatewayUnavailable);
        }
        $payment = PlatformPayment::query()->forceCreate([
            'invoice_id' => $invoice->id, 'salon_id' => $invoice->salon_id, 'method' => 'gateway', 'provider' => $gateway->name(),
            'provider_ref' => $checkout['reference'], 'checkout_url' => $checkout['redirect_url'],
            'amount' => $invoice->total_amount, 'currency' => $invoice->currency, 'status' => 'pending',
        ]);

        return ['payment' => $payment, 'redirect_url' => $checkout['redirect_url']];
    }

    /**
     * A gateway webhook the salon payments did not recognise. Returns whether it was ours.
     */
    public function handleWebhook(string $provider, GatewayWebhook $webhook): bool
    {
        return DB::transaction(function () use ($provider, $webhook) {
            $payment = PlatformPayment::query()->where('provider', $provider)->where('provider_ref', $webhook->reference)->lockForUpdate()->first();
            if ($payment === null) {
                return false;
            }
            if ($payment->status !== 'pending' || $webhook->status === 'pending') {
                return true; // already final, or nothing to do yet
            }
            if ($webhook->amountMinor !== null && ($webhook->amountMinor !== $payment->amount || $webhook->currency !== $payment->currency)) {
                $payment->forceFill(['status' => 'failed', 'note' => 'amount or currency mismatch'])->save();

                return true;
            }
            if ($webhook->status === 'succeeded') {
                $payment->forceFill(['status' => 'succeeded', 'succeeded_at' => now()])->save();
                $this->markPaid($payment);
            } else {
                $payment->forceFill(['status' => 'failed'])->save();
                $invoice = PlatformInvoice::query()->findOrFail($payment->invoice_id);
                $this->notify->notify(Salon::query()->findOrFail($payment->salon_id), 'billing.payment_failed', ['number' => $invoice->number, 'dedupe' => 'failed:'.$payment->id]);
            }

            return true;
        });
    }

    /** Super Admin records a bank transfer (or another payment received outside the gateway). */
    public function recordManual(PlatformInvoice $invoice, string $note, Model $admin): PlatformPayment
    {
        return DB::transaction(function () use ($invoice, $note, $admin) {
            $invoice = PlatformInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->status !== PlatformInvoice::OPEN) {
                throw new AppException(ErrorCode::InvoiceNotPayable);
            }
            $payment = PlatformPayment::query()->forceCreate([
                'invoice_id' => $invoice->id, 'salon_id' => $invoice->salon_id, 'method' => 'bank_transfer', 'amount' => $invoice->total_amount,
                'currency' => $invoice->currency, 'status' => 'succeeded', 'note' => $note, 'recorded_by' => $admin->getKey(), 'succeeded_at' => now(),
            ]);
            $this->markPaid($payment, $admin);

            return $payment;
        });
    }

    private function markPaid(PlatformPayment $payment, ?Model $actor = null): void
    {
        $invoice = PlatformInvoice::query()->whereKey($payment->invoice_id)->lockForUpdate()->firstOrFail();
        if ($invoice->status !== PlatformInvoice::OPEN) {
            return; // paid twice (e.g. a transfer and a card): the extra payment stays on record for a refund
        }
        $invoice->forceFill(['status' => PlatformInvoice::PAID, 'paid_at' => now()])->save();
        AuditLogger::record('billing.invoice_paid', $invoice, ['status' => 'open'], ['status' => 'paid', 'method' => $payment->method], $invoice->salon_id, $actor);
        $this->notify->notify(Salon::query()->findOrFail($invoice->salon_id), 'billing.payment_received', [
            'number' => $invoice->number, 'amount' => Money::ofMinor($invoice->total_amount, $invoice->currency)->format(), 'dedupe' => 'paid:'.$invoice->number,
        ]);
        if ($invoice->subscription_id !== null) {
            $this->subscriptions->afterPayment($invoice->subscription_id);
        }
    }
}
