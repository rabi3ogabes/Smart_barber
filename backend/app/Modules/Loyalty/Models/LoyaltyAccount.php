<?php

namespace App\Modules\Loyalty\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * Cached balances of one customer in one program. Only the Ledger writes it, in the same transaction
 * as the ledger row; it can always be rebuilt from loyalty_transactions.
 *
 * @property int $id
 * @property int $salon_id
 * @property int $program_id
 * @property int $customer_id
 * @property int $points_balance
 * @property int $punches
 */
class LoyaltyAccount extends Model
{
    use BelongsToSalon;

    protected $fillable = ['program_id', 'customer_id'];

    protected $attributes = ['points_balance' => 0, 'punches' => 0];

    protected function casts(): array
    {
        return ['points_balance' => 'integer', 'punches' => 'integer'];
    }
}
