<?php

namespace App\Modules\Notification\Jobs;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Models\NotificationTemplate;
use App\Modules\Notification\Senders\ChannelSender;
use App\Modules\Notification\Senders\EmailSender;
use App\Modules\Notification\Senders\InAppSender;
use App\Modules\Notification\Senders\PushSender;
use App\Modules\Notification\Senders\SmsSender;
use App\Modules\Notification\Senders\WhatsAppChannel;
use App\Modules\Notification\Support\NotificationCatalog;
use App\Modules\Notification\Support\Recipient;
use App\Modules\Notification\Support\TemplateRenderer;
use App\Modules\Notification\Support\VariableEnricher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use RuntimeException;
use Throwable;

/**
 * Sends one logged message: renders it in the recipient's language with fresh values, sends it
 * through the channel's provider, and records the provider's id. Retried with backoff; after the
 * last try the log says failed with the error. A row that is no longer queued is never resent.
 */
final class SendNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public readonly int $logId)
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        // The log row knows its salon. A job pushed after a commit outside any tenant (billing runs,
        // console commands) carries no salon in its payload, so it is taken from the row.
        $log = Tenancy::bypass(fn () => NotificationLog::query()->find($this->logId));
        if ($log === null || $log->status !== NotificationLog::QUEUED) {
            return;
        }
        if (Tenancy::id() !== $log->salon_id) {
            Tenancy::runAs(Salon::query()->findOrFail($log->salon_id), fn () => $this->deliver($log));

            return;
        }
        $this->deliver($log);
    }

    private function deliver(NotificationLog $log): void
    {
        $class = Relation::getMorphedModel($log->notifiable_type);
        $notifiable = $class === null ? null : $class::query()->find($log->notifiable_id);
        $to = $notifiable === null ? null : Recipient::resolve($notifiable);
        if ($to === null) {
            $log->forceFill(['status' => NotificationLog::SUPPRESSED, 'reason' => 'no_recipient'])->save();

            return;
        }
        $salon = Salon::query()->findOrFail($log->salon_id);
        $vars = VariableEnricher::enrich($salon, $log->variables, $log->locale, $to->name);
        $text = TemplateRenderer::render($log->event_key, $log->channel, $log->locale, $vars);
        $linkPattern = NotificationCatalog::get($log->event_key)['link'] ?? null;
        $link = $linkPattern === null ? null : (TemplateRenderer::fill($linkPattern, $vars, 'en') ?: null);
        $params = [];
        foreach (is_array($vars['whatsapp_params'] ?? null) ? $vars['whatsapp_params'] : self::paramsFor($log) as $p) {
            // Each parameter sits inside the template's own text, so in Arabic it is isolated too.
            $value = TemplateRenderer::fill('{{'.$p.'}}', $vars, $log->locale);
            $params[] = $log->locale === 'ar' && $value !== '' ? TemplateRenderer::FSI.$value.TemplateRenderer::PDI : $value;
        }
        $message = [
            'title' => $text['title'],
            'body' => $text['body'],
            'link' => $link,
            'data' => ['event' => $log->event_key] + array_filter(['booking' => $vars['booking'] ?? null, 'entry' => $vars['entry'] ?? null], 'is_string'),
            'whatsapp_template' => is_string($vars['whatsapp_template'] ?? null) ? $vars['whatsapp_template'] : null,
            'whatsapp_params' => $params,
        ];

        $log->forceFill(['attempts' => $log->attempts + 1, 'rendered' => ['title' => $message['title'], 'body' => $message['body'], 'link' => $link]])->save();
        try {
            $result = $this->sender($log->channel)->send($log, $to, $message);
        } catch (Throwable $e) {
            $log->forceFill(['error' => mb_substr($e->getMessage(), 0, 2000)])->save();

            throw $e;
        }
        $log->forceFill([
            'status' => $result['status'] ?? NotificationLog::SENT,
            'provider' => $result['provider'],
            'provider_message_id' => $result['id'],
            'sent_at' => now(),
            'delivered_at' => ($result['status'] ?? null) === NotificationLog::DELIVERED ? now() : null,
            'error' => null,
        ])->save();
    }

    public function failed(Throwable $e): void
    {
        NotificationLog::query()->whereKey($this->logId)->where('status', NotificationLog::QUEUED)
            ->update(['status' => NotificationLog::FAILED, 'failed_at' => now(), 'error' => mb_substr($e->getMessage(), 0, 2000)]);
    }

    private function sender(string $channel): ChannelSender
    {
        return match ($channel) {
            'in_app' => app(InAppSender::class),
            'push' => app(PushSender::class),
            'email' => app(EmailSender::class),
            'sms' => app(SmsSender::class),
            'whatsapp' => app(WhatsAppChannel::class),
            default => throw new RuntimeException("Unknown channel {$channel}"),
        };
    }

    /**
     * The salon's WhatsApp template parameters for an event, in order ("name,date,time").
     *
     * @return list<string>
     */
    private static function paramsFor(NotificationLog $log): array
    {
        if ($log->channel !== 'whatsapp') {
            return [];
        }
        $body = NotificationTemplate::query()->where('event_key', $log->event_key)->where('channel', 'whatsapp')->where('locale', $log->locale)->value('body');

        return array_values(array_filter(array_map('trim', explode(',', (string) $body))));
    }
}
