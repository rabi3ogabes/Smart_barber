<?php

namespace App\Modules\Loyalty\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The loyalty ledger: earn, redeem, expire, adjust, reverse. Append-only (ADR-003); unique per
 * program, source and type, so nothing is earned or redeemed twice for the same source.
 *
 * @property int $id
 * @property int $program_id
 * @property int $customer_id
 * @property string $type
 * @property int $points
 * @property int $punches
 * @property string $source_type
 * @property int|null $source_id
 * @property int|null $reverses_id
 * @property Carbon|null $expires_at
 * @property string|null $reason
 * @property Carbon $created_at
 */
class LoyaltyTransaction extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    protected $fillable = ['program_id', 'customer_id', 'type', 'points', 'punches', 'source_type', 'source_id', 'reverses_id', 'expires_at', 'reason', 'actor_type', 'actor_id'];

    protected function casts(): array
    {
        return ['points' => 'integer', 'punches' => 'integer', 'expires_at' => 'datetime', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('loyalty_transactions is append-only.'));
        static::deleting(fn () => throw new LogicException('loyalty_transactions is append-only.'));
    }
}
