<?php

namespace App\Modules\Marketing\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A discount customers can redeem at the till by code: fixed (minor units) or percent (basis
 * points), on the whole order or on chosen services, with dates and use limits.
 *
 * @property int $id
 * @property string $public_id
 * @property string $code
 * @property string $calc
 * @property int $value
 * @property int|null $max_uses
 * @property int $per_customer_limit
 * @property list<int>|null $service_ids
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 */
class OfferCode extends Model
{
    use BelongsToSalon, HasPublicId;

    protected $fillable = ['code', 'calc', 'value', 'max_uses', 'per_customer_limit', 'service_ids', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'max_uses' => 'integer',
            'per_customer_limit' => 'integer',
            'service_ids' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isLiveAt(Carbon $at): bool
    {
        return $this->is_active && ($this->starts_at === null || $this->starts_at->lessThanOrEqualTo($at)) && ($this->ends_at === null || $this->ends_at->greaterThan($at));
    }
}
