<?php

namespace App\Modules\Notification\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One message on one channel to one person: what was decided, rendered and sent, and what the
 * provider reported back. Status only moves forward (queued → sent → delivered → read), or ends
 * in failed / suppressed.
 *
 * @property int $id
 * @property int $salon_id
 * @property string $notifiable_type
 * @property int $notifiable_id
 * @property string $event_key
 * @property string $channel
 * @property string $locale
 * @property int|null $campaign_id
 * @property string $status
 * @property string|null $reason
 * @property string|null $provider
 * @property string|null $provider_message_id
 * @property string|null $error
 * @property array<string, mixed> $variables
 * @property array<string, mixed>|null $rendered
 * @property int $attempts
 * @property Carbon|null $sent_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $read_at
 * @property Carbon|null $failed_at
 * @property Carbon $created_at
 */
class NotificationLog extends Model
{
    use BelongsToSalon;

    public const QUEUED = 'queued';

    public const SENT = 'sent';

    public const DELIVERED = 'delivered';

    public const READ = 'read';

    public const FAILED = 'failed';

    public const SUPPRESSED = 'suppressed';

    /** Order of the delivery statuses a provider reports (never move backwards). */
    public const RANK = [self::QUEUED => 0, self::SENT => 1, self::DELIVERED => 2, self::READ => 3];

    protected $fillable = ['notifiable_type', 'notifiable_id', 'event_key', 'channel', 'locale', 'campaign_id', 'status', 'reason', 'provider', 'variables', 'rendered'];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'rendered' => 'array',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }
}
