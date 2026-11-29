<?php

namespace App\Modules\Analytics\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One day of numbers for the salon, a branch, a barber or a service (ADR-017). Rebuilt by
 * `AggregateDay` from the ledgers; dashboards and the assistant read these, never raw scans.
 *
 * @property int $id
 * @property Carbon $date
 * @property string $grain
 * @property int $grain_id
 * @property int $branch_key
 * @property int $revenue_amount
 * @property int $tips_amount
 * @property int $refunds_amount
 * @property int $items_sold
 * @property int $bookings_total
 * @property int $bookings_completed
 * @property int $bookings_cancelled
 * @property int $bookings_no_show
 * @property int $booked_minutes
 * @property int $available_minutes
 * @property int $customers_served
 * @property int $new_customers
 * @property int $returning_customers
 * @property int $loyalty_points_issued
 * @property int $loyalty_points_redeemed
 * @property int $loyalty_punches_issued
 * @property int $loyalty_redemptions
 * @property int $active_members
 * @property int $membership_mrr_amount
 * @property string $currency
 * @property Carbon $computed_at
 */
class MetricDaily extends Model
{
    use BelongsToSalon;

    public const SALON = 'salon';

    public const BRANCH = 'branch';

    public const BARBER = 'barber';

    public const SERVICE = 'service';

    /** The additive counters (summed across days and branches). */
    public const SUMS = [
        'revenue_amount', 'tips_amount', 'refunds_amount', 'items_sold', 'bookings_total', 'bookings_completed', 'bookings_cancelled',
        'bookings_no_show', 'booked_minutes', 'available_minutes', 'customers_served', 'new_customers', 'returning_customers',
        'loyalty_points_issued', 'loyalty_points_redeemed', 'loyalty_punches_issued', 'loyalty_redemptions',
    ];

    public $timestamps = false;

    protected $table = 'metrics_daily';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'computed_at' => 'datetime'];
    }
}
