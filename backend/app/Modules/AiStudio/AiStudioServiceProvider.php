<?php

namespace App\Modules\AiStudio;

use App\Core\Contracts\AiImageProvider;
use App\Core\Providers\Fakes\FakeAiImageProvider;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\AiStudio\Providers\OpenAiImageProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * AiStudio module (L6): try-on sessions and queued generations, saved styles, recommendations.
 * The image provider is chosen by config (ADR-014); the fake is never used for real customers.
 */
final class AiStudioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiImageProvider::class, function () {
            $key = (string) config('smartbarber.ai.openai.key');

            return config('smartbarber.ai.image_provider') === 'openai' && $key !== ''
                ? new OpenAiImageProvider($key, (string) config('smartbarber.ai.openai.image_model'), (int) config('smartbarber.ai.openai.cost_units'))
                : new FakeAiImageProvider;
        });
    }

    public function boot(): void
    {
        Relation::morphMap(['ai_studio_session' => StudioSession::class, 'ai_generation' => Generation::class]);
    }
}
