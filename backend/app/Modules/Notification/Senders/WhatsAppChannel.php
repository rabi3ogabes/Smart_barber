<?php

namespace App\Modules\Notification\Senders;

use App\Core\Contracts\UsageMeter;
use App\Core\Contracts\WhatsAppProvider;
use App\Core\Contracts\WhatsAppSender;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Support\Recipient;
use RuntimeException;

/**
 * WhatsApp from the salon's own number: an approved template, or — only inside the customer's
 * 24-hour service window — a free-form text. The router already refused anything else.
 */
final class WhatsAppChannel implements ChannelSender
{
    public function __construct(private readonly WhatsAppProvider $provider) {}

    public function send(NotificationLog $log, Recipient $to, array $message): array
    {
        $account = WhatsAppAccount::query()->where('status', 'active')->first() ?? throw new RuntimeException('No active WhatsApp account');
        $from = new WhatsAppSender($account->waba_id, $account->phone_number_id, $account->credentials);
        $phone = ltrim((string) $to->phone, '+');
        $template = $message['whatsapp_template'] ?? null;
        $id = $template !== null
            ? $this->provider->sendTemplate($from, $phone, $template, $log->locale, $message['whatsapp_params'] ?? [])
            : $this->provider->sendText($from, $phone, $message['title']."\n".$message['body']);

        app(UsageMeter::class)->record((int) $log->salon_id, 'whatsapp_message', 1, $log); // plan meter (ADR-019)

        return ['provider' => $this->provider->name(), 'id' => $id];
    }
}
