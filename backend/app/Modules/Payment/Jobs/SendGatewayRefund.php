<?php

namespace App\Modules\Payment\Jobs;

use App\Core\Money\Money;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Actions\SettlePayment;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\Gateways;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends a pending online refund to its provider. Retries with back-off; a definite decline marks the
 * refund failed (the money stays with the salon and the order shows it).
 */
final class SendGatewayRefund implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(public readonly int $refundId)
    {
        $this->onQueue('payments');
    }

    public function handle(SettlePayment $settle): void
    {
        $refund = Tenancy::bypass(fn () => Payment::query()->find($this->refundId));
        if ($refund === null || $refund->status->isFinal()) {
            return;
        }
        Tenancy::runAs(Salon::query()->findOrFail($refund->salon_id), function () use ($refund, $settle) {
            $original = $refund->refundOf;
            $gateway = $refund->provider !== null ? Gateways::get($refund->provider) : null;
            if ($original === null || $original->provider_ref === null || $gateway === null) {
                $settle($refund, 'failed');

                return;
            }
            $result = $gateway->refund($original->provider_ref, Money::ofMinor(-$refund->amount, $refund->currency));
            if ($result['status'] !== 'pending') {
                $settle($refund, $result['status'] === 'succeeded' ? 'succeeded' : 'failed', $result['reference']);
            } elseif ($refund->provider_ref === null) {
                $refund->forceFill(['provider_ref' => $result['reference']])->save(); // settled later by the refund webhook
            }
        });
    }
}
