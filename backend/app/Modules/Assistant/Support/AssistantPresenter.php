<?php

namespace App\Modules\Assistant\Support;

use App\Modules\Assistant\Models\AssistantConversation;
use App\Modules\Assistant\Models\AssistantMessage;

/**
 * The assistant's JSON: conversations and messages. Tool inputs and outputs stay on the server;
 * the user sees the answer, its metric chips and suggested actions.
 */
final class AssistantPresenter
{
    /** @return array<string, mixed> */
    public static function conversation(AssistantConversation $c): array
    {
        return ['id' => $c->public_id, 'title' => $c->title, 'locale' => $c->locale, 'updated_at' => $c->updated_at->toIso8601ZuluString()];
    }

    /** @return array<string, mixed> */
    public static function message(AssistantMessage $m): array
    {
        return [
            'id' => $m->public_id,
            'role' => $m->role,
            'status' => $m->status,
            'content' => $m->content,
            'sources' => $m->sources ?? [],
            'suggestions' => array_map(fn (array $s) => ['label' => $s['label'], 'action' => $s['action'], 'url' => $s['url']], $m->suggestions ?? []),
            'error' => $m->error,
            'created_at' => $m->created_at->toIso8601ZuluString(),
        ];
    }
}
