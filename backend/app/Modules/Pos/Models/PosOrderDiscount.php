<?php

namespace App\Modules\Pos\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * A discount on a whole order (`pos_order_item_id` null) or on one line. `value` is minor units for
 * `fixed` and basis points for `percent`; `amount` is what it resolved to at the last recalculation.
 *
 * @property int $id
 * @property int $pos_order_id
 * @property int|null $pos_order_item_id
 * @property string|null $source_ref_type
 * @property int|null $source_ref_id
 * @property string $source
 * @property string $calc
 * @property int $value
 * @property int $amount
 * @property string $reason
 * @property int $applied_by
 * @property int|null $approved_by
 */
class PosOrderDiscount extends Model
{
    use BelongsToSalon;

    protected $fillable = ['pos_order_id', 'pos_order_item_id', 'source', 'source_ref_type', 'source_ref_id', 'calc', 'value', 'reason', 'applied_by', 'approved_by'];

    protected $attributes = ['source' => 'manual', 'amount' => 0];

    protected function casts(): array
    {
        return ['value' => 'integer', 'amount' => 'integer'];
    }
}
