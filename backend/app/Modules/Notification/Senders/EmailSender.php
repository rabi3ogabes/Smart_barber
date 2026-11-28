<?php

namespace App\Modules\Notification\Senders;

use App\Modules\Notification\Mail\NotificationMail;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Support\Recipient;
use Illuminate\Support\Facades\Mail;

final class EmailSender implements ChannelSender
{
    public function send(NotificationLog $log, Recipient $to, array $message): array
    {
        $sent = Mail::to((string) $to->email)->send(new NotificationMail($message['title'], $message['body'], $message['link'], $log->locale));

        return ['provider' => 'mail', 'id' => $sent?->getMessageId()];
    }
}
