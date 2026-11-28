<?php

namespace App\Modules\AiStudio\Models;

use App\Core\Media\Media;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One AI Studio photo session. `original_media_id` points at the prepared original (EXIF stripped,
 * resized) and is never modified; it is purged after the salon's retention days or when the
 * customer deletes the session.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $customer_id
 * @property int|null $original_media_id
 * @property string $status
 * @property Carbon $delete_after
 * @property Carbon|null $original_deleted_at
 * @property Carbon|null $deleted_at
 * @property Carbon $created_at
 */
class StudioSession extends Model
{
    use BelongsToSalon, HasPublicId;

    protected $table = 'ai_studio_sessions';

    protected $fillable = ['customer_id', 'original_media_id', 'status', 'delete_after'];

    protected function casts(): array
    {
        return ['delete_after' => 'datetime', 'original_deleted_at' => 'datetime', 'deleted_at' => 'datetime'];
    }

    /** @return BelongsTo<Media, $this> */
    public function originalPhoto(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'original_media_id');
    }

    /** @return HasMany<Generation, $this> */
    public function generations(): HasMany
    {
        return $this->hasMany(Generation::class, 'session_id')->orderByDesc('id');
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && $this->original_media_id !== null;
    }
}
