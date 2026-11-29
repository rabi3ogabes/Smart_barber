<?php

namespace App\Modules\Assistant\Actions;

use App\Core\Contracts\AiTextProvider;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Assistant\Jobs\AnswerQuestion;
use App\Modules\Assistant\Models\AssistantConversation;
use App\Modules\Assistant\Models\AssistantMessage;
use App\Modules\Assistant\Support\AssistantLimits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Stores a question and queues the answer (rule 9: the model is never called inside the request).
 * Refuses when the assistant isn't connected in production, when a limit is reached, or while the
 * same conversation is still being answered.
 */
final class AskAssistant
{
    public function __construct(private readonly AiTextProvider $provider) {}

    /** @return array{0: AssistantConversation, 1: AssistantMessage, 2: AssistantMessage} conversation, question, pending reply */
    public function __invoke(Salon $salon, User $user, string $question, string $locale, ?AssistantConversation $conversation = null): array
    {
        if (! $this->provider->isReal() && app()->isProduction()) {
            throw new AppException(ErrorCode::AssistantUnavailable);
        }

        [$c, $q, $reply] = DB::transaction(function () use ($salon, $user, $question, $locale, $conversation) {
            User::query()->whereKey($user->id)->lockForUpdate()->first(); // one question at a time per user
            $usage = AssistantLimits::usage($salon, $user->id);
            if ($usage['daily_used'] >= $usage['daily_limit']) {
                throw new AppException(ErrorCode::AssistantDailyLimit);
            }
            if ($usage['monthly_limit'] > 0 && $usage['monthly_used'] >= $usage['monthly_limit']) {
                throw new AppException(ErrorCode::AssistantMonthlyLimit);
            }
            $c = $conversation ?? AssistantConversation::query()->create([
                'user_id' => $user->id, 'title' => Str::limit(preg_replace('/\s+/u', ' ', $question) ?? $question, 80, '…'), 'locale' => $locale,
            ]);
            if ($c->messages()->where('status', AssistantMessage::PENDING)->exists()) {
                throw new AppException(ErrorCode::AssistantBusy);
            }
            $q = $c->messages()->create(['role' => AssistantMessage::USER, 'content' => $question]);
            $reply = $c->messages()->create(['role' => AssistantMessage::ASSISTANT, 'status' => AssistantMessage::PENDING, 'content' => '']);
            $c->forceFill(['locale' => $locale])->touch();

            return [$c, $q, $reply];
        });

        AnswerQuestion::dispatch($reply->id, $user->id)->afterCommit();

        return [$c, $q, $reply];
    }
}
