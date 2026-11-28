<?php

namespace App\Modules\AiStudio\Actions;

use App\Modules\AiStudio\Jobs\PurgeStudioMedia;
use App\Modules\AiStudio\Models\StudioSession;

/**
 * Daily (`ai-studio:purge`): originals past their retention date are deleted; the session stays
 * (results the customer saved remain) but can't make new try-ons.
 *
 * @return int how many originals were purged
 */
final class PurgeExpiredOriginals
{
    public function __invoke(): int
    {
        $count = 0;
        StudioSession::query()->whereNotNull('original_media_id')->where('delete_after', '<=', now())->orderBy('id')
            ->each(function (StudioSession $s) use (&$count) {
                $media = $s->original_media_id;
                $s->forceFill(['original_media_id' => null, 'original_deleted_at' => now()])->save();
                PurgeStudioMedia::dispatch($s->salon_id, [(int) $media]);
                $count++;
            });

        return $count;
    }
}
