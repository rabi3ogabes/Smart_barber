<?php

namespace App\Modules\Notification\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only consent ledger per customer, channel and scope (`all` = any message on that
 * channel, `marketing` = offers). The latest row decides; nothing is ever updated.
 *
 * @property int $id
 * @property int $customer_id
 * @property string $channel
 * @property string $scope
 * @property string $action
 * @property string $source
 */
class CommunicationConsent extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    protected $fillable = ['customer_id', 'channel', 'scope', 'action', 'source', 'actor_type', 'actor_id'];
}
