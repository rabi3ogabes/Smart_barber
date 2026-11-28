<?php

namespace App\Modules\Smart\Models;

use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A customer's usual gap between visits and the date we expect them back (recomputed nightly
 * from completed visits; never edited by hand).
 *
 * @property int $id
 * @property int $customer_id
 * @property int $visits_counted
 * @property int $typical_interval_days
 * @property Carbon $last_visit_on
 * @property Carbon $predicted_next_visit_on
 * @property Carbon|null $last_reminded_at
 * @property Carbon|null $snoozed_until
 * @property Carbon $computed_at
 */
class CustomerInsight extends Model
{
    use BelongsToSalon;

    protected $fillable = ['customer_id', 'visits_counted', 'typical_interval_days', 'last_visit_on', 'predicted_next_visit_on', 'last_reminded_at', 'snoozed_until', 'computed_at'];

    protected function casts(): array
    {
        return [
            'visits_counted' => 'integer',
            'typical_interval_days' => 'integer',
            'last_visit_on' => 'date',
            'predicted_next_visit_on' => 'date',
            'last_reminded_at' => 'datetime',
            'snoozed_until' => 'date',
            'computed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
