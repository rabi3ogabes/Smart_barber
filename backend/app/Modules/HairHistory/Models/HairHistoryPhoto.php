<?php

namespace App\Modules\HairHistory\Models;

use App\Core\Media\Media;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A private photo of a visit, linked to the consent row it was taken under.
 *
 * @property int $id
 * @property int $hair_history_id
 * @property int $media_id
 * @property string $angle
 * @property int $consent_id
 */
class HairHistoryPhoto extends Model
{
    use BelongsToSalon;

    public const ANGLES = ['front', 'left', 'right', 'back', 'top'];

    protected $fillable = ['hair_history_id', 'media_id', 'angle', 'consent_id'];

    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
