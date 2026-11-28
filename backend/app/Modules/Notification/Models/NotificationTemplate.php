<?php

namespace App\Modules\Notification\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * A salon's wording for one event, channel and language (overrides the platform default in
 * lang/{ar,en}/notifications.php). For WhatsApp it names the approved template to send.
 *
 * @property int $id
 * @property string $event_key
 * @property string $channel
 * @property string $locale
 * @property string|null $subject
 * @property string $body
 * @property string|null $whatsapp_template
 * @property bool $is_active
 */
class NotificationTemplate extends Model
{
    use BelongsToSalon;

    protected $fillable = ['event_key', 'channel', 'locale', 'subject', 'body', 'whatsapp_template', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
