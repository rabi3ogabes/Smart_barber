<?php

namespace App\Modules\Loyalty\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A reward issued when a punch card fills: available → redeemed | expired | voided.
 *
 * @property int $id
 * @property string $public_id
 * @property int $program_id
 * @property int $customer_id
 * @property string $status
 * @property int $issued_transaction_id
 * @property int|null $redeemed_transaction_id
 * @property Carbon|null $expires_at
 * @property Carbon $created_at
 */
class LoyaltyReward extends Model
{
    use BelongsToSalon, HasPublicId;

    protected $fillable = ['program_id', 'customer_id', 'status', 'issued_transaction_id', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    /** @return BelongsTo<LoyaltyProgram, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'program_id')->withTrashed();
    }
}
