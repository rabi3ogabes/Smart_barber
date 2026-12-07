<?php

namespace App\Modules\Nearby\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append-only: one row per geofence entry the app reported, with the server's decision. Only
 * `opened_at` and `booking_id` are filled in later (attribution), never the decision.
 *
 * @property int $id
 * @property int $customer_id
 * @property int $zone_id
 * @property int $branch_id
 * @property string $client_event_id
 * @property string $decision
 * @property string|null $reason
 * @property int|null $notification_log_id
 * @property Carbon $entered_at
 * @property Carbon|null $opened_at
 * @property int|null $booking_id
 * @property Carbon $created_at
 */
class NearbyEvent extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    public const SENT = 'sent';

    public const SKIPPED = 'skipped';

    protected $fillable = ['customer_id', 'zone_id', 'branch_id', 'client_event_id', 'decision', 'reason', 'notification_log_id', 'entered_at'];

    protected function casts(): array
    {
        return ['entered_at' => 'datetime', 'opened_at' => 'datetime'];
    }
}
