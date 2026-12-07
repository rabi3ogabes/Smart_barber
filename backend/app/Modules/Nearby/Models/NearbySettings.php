<?php

namespace App\Modules\Nearby\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * A salon's own nearby-alert limits, always within the platform ceilings (NearbyLimits).
 *
 * @property int $id
 * @property bool $enabled
 * @property int $max_per_day
 * @property int $max_per_week
 * @property int $min_gap_hours
 * @property bool $skip_if_booked_today
 * @property int $skip_if_visited_days
 */
class NearbySettings extends Model
{
    use BelongsToSalon;

    protected $table = 'nearby_settings';

    protected $fillable = ['enabled', 'max_per_day', 'max_per_week', 'min_gap_hours', 'skip_if_booked_today', 'skip_if_visited_days'];

    protected $attributes = ['enabled' => false, 'max_per_day' => 1, 'max_per_week' => 2, 'min_gap_hours' => 24, 'skip_if_booked_today' => true, 'skip_if_visited_days' => 3];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean', 'max_per_day' => 'integer', 'max_per_week' => 'integer', 'min_gap_hours' => 'integer',
            'skip_if_booked_today' => 'boolean', 'skip_if_visited_days' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self;
    }
}
