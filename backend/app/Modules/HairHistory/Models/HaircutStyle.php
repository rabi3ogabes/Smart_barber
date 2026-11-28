<?php

namespace App\Modules\HairHistory\Models;

use App\Core\Media\Media;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalonOrPlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * A hair or beard style for chips and history (erd §11). Platform defaults have no salon; a salon
 * adds its own. `service_id` maps a style to a service for "Book this style".
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $salon_id
 * @property array<string, string>|null $traits
 * @property string $kind
 * @property string $category
 * @property int|null $image_media_id
 * @property int|null $service_id
 * @property bool $is_active
 * @property int $sort_order
 */
class HaircutStyle extends Model
{
    use BelongsToSalonOrPlatform, HasPublicId, HasTranslations, SoftDeletes;

    public const KINDS = ['hair', 'beard'];

    public const CATEGORIES = ['fade', 'crop', 'classic', 'textured', 'long', 'beard_trim', 'beard_shape', 'other'];

    /** The barber specialty that covers each style category (AI Studio booking, barber matching). */
    public const CATEGORY_SPECIALTY = [
        'fade' => 'fade',
        'crop' => 'classic_cut',
        'classic' => 'classic_cut',
        'textured' => 'styling',
        'long' => 'long_hair',
        'beard_trim' => 'beard',
        'beard_shape' => 'beard',
    ];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = ['name', 'kind', 'category', 'traits', 'service_id', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'traits' => 'array'];
    }

    /** @return BelongsTo<Media, $this> */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }
}
