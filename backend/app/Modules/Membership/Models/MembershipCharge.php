<?php

namespace App\Modules\Membership\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What one membership term was billed: a purchase or a renewal, pending → paid | failed | waived.
 * Unique per membership and term start, so a term is never billed twice.
 *
 * @property int $id
 * @property int|null $customer_membership_id
 * @property int|null $pos_order_id
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property int|null $payment_id
 * @property string $status
 * @property string $kind
 */
class MembershipCharge extends Model
{
    use BelongsToSalon;

    protected $fillable = ['customer_membership_id', 'pos_order_id', 'period_start', 'period_end', 'payment_id', 'status', 'kind'];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date'];
    }
}
