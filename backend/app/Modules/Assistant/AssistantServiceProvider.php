<?php

namespace App\Modules\Assistant;

use App\Core\Contracts\AiTextProvider;
use App\Modules\Assistant\Models\AssistantMessage;
use App\Modules\Assistant\Providers\ClaudeTextProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Assistant module (L8): the business assistant (ADR-017). Binds Claude as the text model when
 * `AI_TEXT_PROVIDER=anthropic` and a key is set; otherwise the core fake stays bound, and
 * production refuses questions (503 ASSISTANT_UNAVAILABLE).
 */
final class AssistantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $config = (array) config('smartbarber.ai.anthropic');
        if (config('smartbarber.ai.text_provider') === 'anthropic' && ! empty($config['key'])) {
            $this->app->singleton(AiTextProvider::class, fn () => new ClaudeTextProvider((string) $config['key'], (string) $config['model'], (int) ($config['max_tokens'] ?? 4000)));
        }
    }

    public function boot(): void
    {
        Relation::morphMap(['assistant_message' => AssistantMessage::class]);
    }
}
