<?php

namespace App\Modules\Nearby\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Core\Tenancy\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One nearby-alert zone per branch: centre, radius, the ar/en message and the local hours when an
 * alert may go out.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $branch_id
 * @property bool $is_active
 * @property string $lat
 * @property string $lng
 * @property int $radius_m
 * @property array{en?: string, ar?: string} $title
 * @property array{en?: string, ar?: string} $body
 * @property string $active_from
 * @property string $active_until
 * @property-read Branch $branch
 */
class NearbyZone extends Model
{
    use BelongsToSalon, HasPublicId;

    protected $fillable = ['branch_id', 'is_active', 'lat', 'lng', 'radius_m', 'title', 'body', 'active_from', 'active_until'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'radius_m' => 'integer', 'title' => 'array', 'body' => 'array'];
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function text(string $field, string $locale): string
    {
        $value = $field === 'title' ? $this->title : $this->body;

        return (string) (filled($value[$locale] ?? null) ? $value[$locale] : ($value['en'] ?? $value['ar'] ?? ''));
    }
}
