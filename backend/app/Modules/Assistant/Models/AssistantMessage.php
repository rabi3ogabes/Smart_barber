<?php

namespace App\Modules\Assistant\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A question or an answer. Answers keep the tool calls behind them (input and output), the
 * metric chips shown with them, and any suggested actions.
 *
 * @property int $id
 * @property string $public_id
 * @property int $conversation_id
 * @property string $role
 * @property string $status
 * @property string $content
 * @property list<array<string, mixed>>|null $tool_calls
 * @property list<array<string, mixed>>|null $sources
 * @property list<array<string, mixed>>|null $suggestions
 * @property string|null $error
 * @property string|null $provider
 * @property string|null $model
 * @property int $tokens_in
 * @property int $tokens_out
 * @property Carbon $created_at
 */
class AssistantMessage extends Model
{
    use BelongsToSalon, HasPublicId;

    public const USER = 'user';

    public const ASSISTANT = 'assistant';

    public const PENDING = 'pending';

    public const DONE = 'done';

    public const FAILED = 'failed';

    protected $fillable = ['conversation_id', 'role', 'status', 'content', 'tool_calls', 'sources', 'suggestions', 'error', 'provider', 'model', 'tokens_in', 'tokens_out'];

    protected $attributes = ['status' => self::DONE, 'tokens_in' => 0, 'tokens_out' => 0];

    protected function casts(): array
    {
        return ['tool_calls' => 'array', 'sources' => 'array', 'suggestions' => 'array', 'tokens_in' => 'integer', 'tokens_out' => 'integer'];
    }

    /** @return BelongsTo<AssistantConversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AssistantConversation::class, 'conversation_id');
    }
}
