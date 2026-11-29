<?php

namespace App\Modules\Notification\Jobs;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Customer\Models\Customer;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Models\WhatsAppContact;
use App\Modules\Notification\Support\ConsentLedger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Applies a WhatsApp webhook delivery inside the salon that owns the receiving number:
 *  - statuses (sent, delivered, read, failed) move the message's log forward, never back;
 *  - inbound messages open the 24-hour service window, and STOP / START (also إيقاف / ابدأ)
 *    opt the customer out of or back in to WhatsApp messages from this salon.
 * Every item is recorded once (whatsapp_webhook_events), so redeliveries change nothing.
 */
final class ProcessWhatsAppWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Retried with backoff (Phase 15 audit, REL-02): one transient failure must not lose this. */
    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public const STOP_WORDS = ['STOP', 'UNSUBSCRIBE', 'إيقاف', 'ايقاف', 'الغاء', 'إلغاء'];

    public const START_WORDS = ['START', 'SUBSCRIBE', 'ابدأ', 'ابدا'];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public readonly array $payload)
    {
        $this->onQueue('webhooks');
    }

    public function handle(): void
    {
        foreach ((array) ($this->payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);
                $phoneNumberId = (string) ($value['metadata']['phone_number_id'] ?? '');
                $account = Tenancy::bypass(fn () => WhatsAppAccount::query()->where('phone_number_id', $phoneNumberId)->first());
                $salon = $account === null ? null : Salon::query()->find($account->salon_id);
                if ($salon === null) {
                    continue;
                }
                Tenancy::runAs($salon, function () use ($value) {
                    foreach ((array) ($value['statuses'] ?? []) as $status) {
                        $this->status((array) $status);
                    }
                    foreach ((array) ($value['messages'] ?? []) as $message) {
                        $this->inbound((array) $message);
                    }
                });
            }
        }
    }

    /**
     * @param  array<string, mixed>  $s
     */
    private function status(array $s): void
    {
        $id = (string) ($s['id'] ?? '');
        $state = (string) ($s['status'] ?? '');
        if ($id === '' || ! in_array($state, ['sent', 'delivered', 'read', 'failed'], true) || ! self::once("status:{$id}:{$state}")) {
            return;
        }
        $at = isset($s['timestamp']) ? Carbon::createFromTimestamp((int) $s['timestamp']) : now();
        $log = NotificationLog::query()->where('channel', 'whatsapp')->where('provider_message_id', $id)->first();
        if ($log === null || in_array($log->status, [NotificationLog::SUPPRESSED], true)) {
            return;
        }
        if ($state === 'failed') {
            if (in_array($log->status, [NotificationLog::QUEUED, NotificationLog::SENT], true)) {
                $log->forceFill(['status' => NotificationLog::FAILED, 'failed_at' => $at, 'error' => mb_substr((string) json_encode($s['errors'] ?? []), 0, 2000)])->save();
            }

            return;
        }
        $rank = NotificationLog::RANK;
        if ($rank[$state] > ($rank[$log->status] ?? 99)) {
            $log->forceFill(['status' => $state] + match ($state) {
                'delivered' => ['delivered_at' => $at],
                'read' => ['read_at' => $at, 'delivered_at' => $log->delivered_at ?? $at],
                default => ['sent_at' => $log->sent_at ?? $at],
            })->save();
        }
    }

    /**
     * @param  array<string, mixed>  $m
     */
    private function inbound(array $m): void
    {
        $id = (string) ($m['id'] ?? '');
        $from = preg_replace('/\D+/', '', (string) ($m['from'] ?? ''));
        if ($id === '' || $from === '' || ! self::once("message:{$id}")) {
            return;
        }
        $customer = Customer::query()->where('phone', '+'.$from)->first();
        if ($customer === null) {
            return;
        }
        $at = isset($m['timestamp']) ? Carbon::createFromTimestamp((int) $m['timestamp']) : now();
        $contact = WhatsAppContact::query()->firstOrNew(['customer_id' => $customer->id]);
        $contact->wa_id = $from;
        $contact->last_inbound_at = $contact->last_inbound_at === null || $at->greaterThan($contact->last_inbound_at) ? $at : $contact->last_inbound_at;
        $contact->save();

        $word = mb_strtoupper(trim((string) ($m['text']['body'] ?? $m['button']['text'] ?? '')));
        if (in_array($word, self::STOP_WORDS, true)) {
            ConsentLedger::record($customer, 'whatsapp', 'all', false, 'keyword');
        } elseif (in_array($word, self::START_WORDS, true)) {
            ConsentLedger::record($customer, 'whatsapp', 'all', true, 'keyword');
        }
    }

    /** True the first time this delivery item is seen. */
    private static function once(string $key): bool
    {
        try {
            DB::table('whatsapp_webhook_events')->insert(['event_key' => mb_substr($key, 0, 190), 'created_at' => now()]);

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
