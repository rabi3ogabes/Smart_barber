<?php

namespace App\Modules\HairHistory\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The photo-consent ledger for one salon (append-only): the latest row decides. Granted from the
 * customer app (`app`) or in person on a staff device (`staff_device`, with the staff member).
 *
 * @property int $id
 * @property int $customer_id
 * @property string $action
 * @property string $policy_version
 * @property string $channel
 * @property Carbon $created_at
 */
class PhotoConsent extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    public const POLICY_VERSION = '2026-11';

    protected $table = 'customer_photo_consents';

    protected $fillable = ['customer_id', 'action', 'policy_version', 'channel', 'actor_type', 'actor_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('customer_photo_consents is append-only.'));
        static::deleting(fn () => throw new LogicException('customer_photo_consents is append-only.'));
    }

    /** The customer's current consent row in this salon, if it is a grant. */
    public static function currentGrant(int $customerId): ?self
    {
        $latest = self::query()->where('customer_id', $customerId)->orderByDesc('id')->first();

        return $latest?->action === 'granted' ? $latest : null;
    }
}
