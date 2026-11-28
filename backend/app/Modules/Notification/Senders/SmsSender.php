<?php

namespace App\Modules\Notification\Senders;

use App\Core\Contracts\SmsProvider;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Support\Recipient;

final class SmsSender implements ChannelSender
{
    public function __construct(private readonly SmsProvider $sms) {}

    public function send(NotificationLog $log, Recipient $to, array $message): array
    {
        $text = trim($message['body'].($message['link'] !== null && str_starts_with($message['link'], 'http') ? ' '.$message['link'] : ''));

        return ['provider' => 'sms', 'id' => $this->sms->send((string) $to->phone, $text)];
    }
}
