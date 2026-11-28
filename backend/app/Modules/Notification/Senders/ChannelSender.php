<?php

namespace App\Modules\Notification\Senders;

use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Support\Recipient;

interface ChannelSender
{
    /**
     * Sends one rendered message.
     *
     * @param  array{title: string, body: string, link: string|null, data: array<string, string>, whatsapp_template?: string|null, whatsapp_params?: list<string>}  $message
     * @return array{provider: string, id: string|null, status?: string}
     */
    public function send(NotificationLog $log, Recipient $to, array $message): array;
}
