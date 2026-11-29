<?php

namespace App\Modules\Payment\Jobs;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Actions\SettlePayment;
use App\Modules\Payment\Events\GatewayWebhookUnmatched;
use App\Modules\Payment\Models\GatewayWebhookEvent;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Support\Gateways;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * Applies one stored, signature-checked webhook on the `webhooks` queue. Safe to run twice: the event
 * row is locked and skipped once processed, and SettlePayment ignores payments that are already final.
 * The amount and currency must match the payment, or the event is rejected and logged.
 */
final class ProcessGatewayWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public readonly int $eventRowId)
    {
        $this->onQueue('webhooks');
    }

    public function handle(SettlePayment $settle): void
    {
        DB::transaction(function () use ($settle) {
            $event = GatewayWebhookEvent::query()->whereKey($this->eventRowId)->lockForUpdate()->first();
            if ($event === null || $event->processed_at !== null || ! $event->signature_valid) {
                return;
            }
            $gateway = Gateways::get($event->provider);
            if ($gateway === null) {
                $event->forceFill(['error' => 'gateway not configured'])->save();

                return;
            }
            $webhook = $gateway->parseWebhook((string) json_encode($event->payload));
            $payment = Tenancy::bypass(fn () => Payment::query()->where('provider', $event->provider)->where('provider_ref', $webhook->reference)->first());
            if ($payment === null) {
                $claimed = in_array(true, Event::dispatch(new GatewayWebhookUnmatched($event->provider, $webhook)), true);
                $event->forceFill(['processed_at' => now(), 'error' => $claimed ? null : 'unknown reference'])->save();

                return;
            }
            $event->salon_id = $payment->salon_id;

            if ($webhook->amountMinor !== null && ($webhook->amountMinor !== abs($payment->amount) || $webhook->currency !== $payment->currency)) {
                $event->forceFill(['processed_at' => now(), 'error' => 'amount or currency mismatch'])->save();

                return;
            }
            if ($webhook->status !== 'pending') {
                Tenancy::runAs(Salon::query()->findOrFail($payment->salon_id), fn () => $settle($payment, $webhook->status));
            }
            $event->forceFill(['processed_at' => now(), 'error' => null])->save();
        });
    }

    public function failed(Throwable $e): void
    {
        GatewayWebhookEvent::query()->whereKey($this->eventRowId)->update(['error' => mb_substr($e->getMessage(), 0, 1000)]);
    }
}
