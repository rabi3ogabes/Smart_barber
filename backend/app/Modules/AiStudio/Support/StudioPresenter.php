<?php

namespace App\Modules\AiStudio\Support;

use App\Core\Contracts\StorageService;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\HairHistory\Support\HistoryPresenter;

/**
 * Sessions and generations for the customer app. Images are 10-minute signed URLs to private media.
 */
final class StudioPresenter
{
    public const URL_MINUTES = 10;

    /**
     * @return array<string, mixed>
     */
    public static function session(StudioSession $s): array
    {
        $storage = app(StorageService::class);

        return [
            'id' => $s->public_id,
            'status' => $s->status,
            'original_url' => $s->originalPhoto !== null ? $storage->temporaryUrl($s->originalPhoto, self::URL_MINUTES) : null,
            'delete_after' => $s->delete_after->toIso8601ZuluString(),
            'created_at' => $s->created_at->toIso8601ZuluString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function generation(Generation $g, bool $saved = false): array
    {
        $storage = app(StorageService::class);
        $done = $g->status === Generation::SUCCEEDED && $g->result !== null;

        return [
            'id' => $g->public_id,
            'session' => $g->session?->public_id,
            'status' => $g->status,
            'params' => $g->params,
            'style' => HistoryPresenter::style($g->hairStyle),
            'result_url' => $done ? $storage->temporaryUrl($g->result, self::URL_MINUTES) : null,
            'original_url' => $g->session?->originalPhoto !== null ? $storage->temporaryUrl($g->session->originalPhoto, self::URL_MINUTES) : null,
            'error' => $g->status === Generation::FAILED ? ['code' => $g->error_code, 'message' => __('ui.ai.generation_failed')] : null,
            'attempts' => $g->attempts,
            'saved' => $saved,
            'booking' => StyleMapper::booking($g->hairStyle),
            'created_at' => $g->created_at->toIso8601ZuluString(),
        ];
    }
}
