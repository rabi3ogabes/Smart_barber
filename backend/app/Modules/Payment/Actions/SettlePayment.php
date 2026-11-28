<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Payment\Enums\PaymentKind;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Events\PaymentFailed;
use App\Modules\Payment\Events\PaymentRefunded;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Payment\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * The one allowed change to a payment: pending → succeeded / failed. Idempotent — settling a payment
 * that is already final does nothing and returns false.
 */
final class SettlePayment
{
    /**
     * @param  'succeeded'|'failed'  $status
     */
    public function __invoke(Payment $payment, string $status, ?string $providerRef = null): bool
    {
        return DB::transaction(function () use ($payment, $status, $providerRef) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status->isFinal()) {
                return false;
            }
            $locked->status = $status === 'succeeded' ? PaymentStatus::Succeeded : PaymentStatus::Failed;
            if ($status === 'succeeded') {
                $locked->succeeded_at = now();
            }
            if ($providerRef !== null && $locked->provider_ref === null) {
                $locked->provider_ref = $providerRef;
            }
            $locked->save();

            event(match (true) {
                $status !== 'succeeded' => new PaymentFailed($locked),
                $locked->kind === PaymentKind::Refund => new PaymentRefunded($locked),
                default => new PaymentSucceeded($locked),
            });
            $payment->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }
}
