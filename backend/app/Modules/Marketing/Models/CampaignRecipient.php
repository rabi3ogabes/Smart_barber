<?php

namespace App\Modules\Marketing\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One customer in one campaign: variant, outcome (sent, suppressed with the hub's reason,
 * capped by the frequency limit, failed), the message log, a click, and the booking it led to.
 *
 * @property int $id
 * @property int $campaign_id
 * @property int $customer_id
 * @property string $variant
 * @property string $status
 * @property string|null $reason
 * @property int|null $notification_log_id
 * @property string $token
 * @property Carbon|null $sent_at
 * @property Carbon|null $clicked_at
 * @property int|null $attributed_booking_id
 * @property Carbon|null $attributed_at
 */
class CampaignRecipient extends Model
{
    use BelongsToSalon;

    protected $fillable = ['campaign_id', 'customer_id', 'variant', 'status', 'reason', 'notification_log_id', 'token', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'clicked_at' => 'datetime', 'attributed_at' => 'datetime'];
    }
}
