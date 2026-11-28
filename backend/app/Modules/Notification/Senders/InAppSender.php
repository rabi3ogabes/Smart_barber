<?php

namespace App\Modules\Notification\Senders;

use App\Modules\Notification\Models\InAppNotification;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Support\Recipient;

/** The notification centre (customer app, staff app, dashboard bell). Delivered at once. */
final class InAppSender implements ChannelSender
{
    public function send(NotificationLog $log, Recipient $to, array $message): array
    {
        $row = InAppNotification::query()->create([
            'notifiable_type' => $log->notifiable_type,
            'notifiable_id' => $log->notifiable_id,
            'event_key' => $log->event_key,
            'title' => mb_substr($message['title'], 0, 190),
            'body' => $message['body'],
            'data' => ['link' => $message['link']] + $message['data'],
            'notification_log_id' => $log->id,
        ]);

        return ['provider' => 'database', 'id' => $row->public_id, 'status' => NotificationLog::DELIVERED];
    }
}
