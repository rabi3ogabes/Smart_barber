<?php

namespace App\Modules\Assistant\Models;

use App\Core\Identity\Models\User;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One user's conversation with the business assistant. Private to that user (ADR-017).
 *
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property string $title
 * @property string $locale
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AssistantConversation extends Model
{
    use BelongsToSalon, HasPublicId;

    protected $fillable = ['user_id', 'title', 'locale'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<AssistantMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(AssistantMessage::class, 'conversation_id');
    }
}
