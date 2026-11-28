<?php

namespace App\Modules\Marketing\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * An offer code used on a completed sale (append-only; one per POS discount line).
 *
 * @property int $id
 * @property int $offer_code_id
 * @property int|null $customer_id
 * @property int $pos_order_id
 * @property int $pos_order_discount_id
 * @property int $amount
 */
class OfferCodeRedemption extends Model
{
    use BelongsToSalon;

    public const UPDATED_AT = null;

    protected $fillable = ['offer_code_id', 'customer_id', 'pos_order_id', 'pos_order_discount_id', 'amount'];
}
