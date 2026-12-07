<?php

namespace App\Modules\Nearby\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A customer's explicit opt-in to this salon's nearby alerts (and background location).
 *
 * @property int $id
 * @property int $customer_id
 * @property bool $granted
 * @property Carbon|null $granted_at
 * @property Carbon|null $revoked_at
 * @property string|null $platform
 */
class NearbyConsent extends Model
{
    use BelongsToSalon;

    protected $fillable = ['customer_id', 'granted', 'granted_at', 'revoked_at', 'platform'];

    protected function casts(): array
    {
        return ['granted' => 'boolean', 'granted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
