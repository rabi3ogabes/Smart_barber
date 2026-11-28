<?php

namespace App\Modules\Membership\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The membership usage ledger (append-only, ADR-003): `use` +1 when a covered service is rung up,
 * `reverse` −1 (once per use) when that line is removed, voided or refunded.
 *
 * @property int $id
 * @property int $customer_membership_id
 * @property int $service_id
 * @property int|null $booking_id
 * @property int|null $pos_order_item_id
 * @property string $type
 * @property int $quantity
 * @property int|null $reverses_id
 * @property Carbon $used_at
 * @property Carbon $created_at
 */
class MembershipUsage extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    protected $fillable = ['customer_membership_id', 'service_id', 'booking_id', 'pos_order_item_id', 'type', 'quantity', 'reverses_id', 'used_at', 'actor_type', 'actor_id'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'used_at' => 'datetime', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('membership_usages is append-only.'));
        static::deleting(fn () => throw new LogicException('membership_usages is append-only.'));
    }
}
