<?php

namespace App\Modules\Notification\Support;

use App\Modules\Notification\Models\InAppNotification;

final class InAppPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function present(InAppNotification $n): array
    {
        return [
            'id' => $n->public_id,
            'event' => $n->event_key,
            'title' => $n->title,
            'body' => $n->body,
            'link' => $n->data['link'] ?? null,
            'data' => $n->data,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at->toIso8601ZuluString(),
        ];
    }
}
