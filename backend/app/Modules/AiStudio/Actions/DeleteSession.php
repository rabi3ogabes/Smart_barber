<?php

namespace App\Modules\AiStudio\Actions;

use App\Modules\AiStudio\Jobs\PurgeStudioMedia;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\AiStudio\Models\SavedStyle;
use App\Modules\AiStudio\Models\StudioSession;
use Illuminate\Support\Facades\DB;

/**
 * The customer deletes a session: it is marked deleted at once (nothing is shown again), its saved
 * styles go, and the original and every result file are deleted by a queued job.
 */
final class DeleteSession
{
    public function __invoke(StudioSession $session): void
    {
        DB::transaction(function () use ($session) {
            $session = StudioSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($session->status === 'deleted') {
                return;
            }
            $generations = Generation::query()->where('session_id', $session->id);
            $media = array_values(array_filter([$session->original_media_id, ...(clone $generations)->pluck('result_media_id')->all()]));
            SavedStyle::query()->whereIn('generation_id', (clone $generations)->select('id'))->delete();
            $generations->update(['result_media_id' => null, 'updated_at' => now()]);
            $session->forceFill(['status' => 'deleted', 'deleted_at' => now(), 'original_media_id' => null, 'original_deleted_at' => now()])->save();
            if ($media !== []) {
                PurgeStudioMedia::dispatch($session->salon_id, $media)->afterCommit();
            }
        });
    }
}
