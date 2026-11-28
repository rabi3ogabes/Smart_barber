<?php

namespace App\Modules\Notification\Senders;

use App\Core\Contracts\PushProvider;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Support\Recipient;
use RuntimeException;

/** Push to every device the person registered for the app (FCM). */
final class PushSender implements ChannelSender
{
    public function __construct(private readonly PushProvider $push) {}

    public function send(NotificationLog $log, Recipient $to, array $message): array
    {
        $ids = [];
        $errors = [];
        foreach ($to->pushTokens as $token) {
            try {
                $ids[] = $this->push->send($token, $message['title'], $message['body'], ['link' => (string) $message['link']] + $message['data']);
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($ids === []) {
            throw new RuntimeException('Push failed: '.implode('; ', $errors));
        }

        return ['provider' => 'fcm', 'id' => implode(',', $ids)];
    }
}
