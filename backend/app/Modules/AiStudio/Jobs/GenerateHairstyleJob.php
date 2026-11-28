<?php

namespace App\Modules\AiStudio\Jobs;

use App\Core\Contracts\AiImageProvider;
use App\Core\Contracts\StorageService;
use App\Core\Contracts\UsageMeter;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\AiStudio\Events\GenerationFinished;
use App\Modules\AiStudio\Models\Generation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Runs one try-on on the `ai` queue: reads the (never-modified) original, calls the configured
 * AiImageProvider, stores the result as private PII media and meters it for billing. A provider
 * error is retried with backoff (3 attempts); after the last the generation is `failed` with a
 * stable error code, nothing is billed, and the app shows a friendly message with "Try again".
 */
final class GenerateHairstyleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var list<int> */
    public array $backoff = [10, 30];

    public function __construct(public readonly int $generationId, public readonly int $salonId)
    {
        $this->onQueue('ai');
    }

    public function handle(AiImageProvider $provider, StorageService $storage, UsageMeter $meter): void
    {
        $salon = Salon::query()->find($this->salonId);
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () use ($provider, $storage, $meter) {
            $g = Generation::query()->with('session.originalPhoto')->find($this->generationId);
            if ($g === null || in_array($g->status, [Generation::SUCCEEDED, Generation::FAILED], true)) {
                return; // already settled (a duplicate delivery)
            }
            $original = $g->session?->originalPhoto;
            if ($original === null || $g->session->status !== 'active') {
                $this->markFailed($g, 'ORIGINAL_UNAVAILABLE', 'The photo is no longer available.');

                return;
            }
            $g->forceFill(['status' => Generation::PROCESSING, 'attempts' => $g->attempts + 1, 'provider' => $provider->name(), 'model' => $provider->model()])->save();
            $started = hrtime(true);
            $bytes = (string) Storage::disk($original->disk)->get($original->path);
            $result = $provider->generateHairstyle($bytes, array_filter($g->params, fn ($v) => $v !== null)); // throws → retried
            $tmp = tempnam(sys_get_temp_dir(), 'sb-ai-') ?: throw new \RuntimeException('No temp file');
            file_put_contents($tmp, $result['image']);
            try {
                $media = $storage->store(new UploadedFile($tmp, 'result.jpg', $result['mime'], null, true), 'ai-results', $g, containsPii: true);
            } finally {
                @unlink($tmp);
            }
            $g->forceFill([
                'status' => Generation::SUCCEEDED,
                'result_media_id' => $media->id,
                'cost_units' => $result['cost_units'],
                'latency_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
                'error_code' => null,
                'error_message' => null,
                'finished_at' => now(),
            ])->save();
            $meter->record($g->salon_id, 'ai_generation', 1, $g);
            GenerationFinished::dispatch($g);
        });
    }

    /** Called by the queue after the last attempt failed. */
    public function failed(?Throwable $e): void
    {
        $salon = Salon::query()->find($this->salonId);
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () use ($e) {
            $g = Generation::query()->find($this->generationId);
            if ($g !== null && $g->status !== Generation::SUCCEEDED) {
                report($e);
                $this->markFailed($g, 'PROVIDER_ERROR', mb_substr((string) $e?->getMessage(), 0, 250));
            }
        });
    }

    private function markFailed(Generation $g, string $code, string $message): void
    {
        $g->forceFill(['status' => Generation::FAILED, 'error_code' => $code, 'error_message' => $message, 'finished_at' => now()])->save();
        GenerationFinished::dispatch($g);
    }
}
