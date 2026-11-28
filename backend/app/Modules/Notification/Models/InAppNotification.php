<?php

namespace App\Modules\Notification\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An entry in a person's notification centre at a salon (customer app, staff app, dashboard bell).
 *
 * @property int $id
 * @property string $public_id
 * @property string $notifiable_type
 * @property int $notifiable_id
 * @property string $event_key
 * @property string $title
 * @property string $body
 * @property array<string, mixed> $data
 * @property int|null $notification_log_id
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
class InAppNotification extends Model
{
    use BelongsToSalon, HasPublicId;

    public const UPDATED_AT = null;

    protected $table = 'notifications';

    protected $fillable = ['notifiable_type', 'notifiable_id', 'event_key', 'title', 'body', 'data', 'notification_log_id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'read_at' => 'datetime', 'created_at' => 'datetime'];
    }
}
