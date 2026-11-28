<?php

namespace App\Modules\Smart\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A walk-in waiting at a branch. Position orders the line within a priority; the estimate is
 * recomputed by the server whenever the line or the barbers' day changes.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $branch_id
 * @property int $customer_id
 * @property string|null $guest_name
 * @property list<int> $service_ids
 * @property int|null $preferred_barber_id
 * @property int|null $assigned_barber_id
 * @property int|null $booking_id
 * @property string $status
 * @property string $priority
 * @property int $position
 * @property int $duration_minutes
 * @property Carbon|null $estimated_start_at
 * @property Carbon $joined_at
 * @property Carbon|null $called_at
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $left_at
 * @property Carbon|null $next_notified_at
 * @property string $source
 * @property string|null $reorder_reason
 * @property-read Customer|null $customer
 * @property-read Branch|null $branch
 * @property-read Barber|null $assignedBarber
 * @property-read Barber|null $preferredBarber
 */
class QueueEntry extends Model
{
    use BelongsToSalon, HasPublicId;

    public const WAITING = 'waiting';

    public const CALLED = 'called';

    public const IN_SERVICE = 'in_service';

    public const DONE = 'done';

    public const LEFT = 'left';

    /** Still in the line or in the chair. */
    public const OPEN = [self::WAITING, self::CALLED, self::IN_SERVICE];

    /** Served first, in this order. */
    public const PRIORITIES = ['appointment', 'vip', 'normal'];

    protected $fillable = [
        'branch_id', 'customer_id', 'guest_name', 'service_ids', 'preferred_barber_id', 'assigned_barber_id', 'booking_id',
        'status', 'priority', 'position', 'duration_minutes', 'estimated_start_at', 'joined_at', 'source', 'reorder_reason',
    ];

    protected function casts(): array
    {
        return [
            'service_ids' => 'array',
            'position' => 'integer',
            'duration_minutes' => 'integer',
            'estimated_start_at' => 'datetime',
            'joined_at' => 'datetime',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'left_at' => 'datetime',
            'next_notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<Barber, $this> */
    public function assignedBarber(): BelongsTo
    {
        return $this->belongsTo(Barber::class, 'assigned_barber_id');
    }

    /** @return BelongsTo<Barber, $this> */
    public function preferredBarber(): BelongsTo
    {
        return $this->belongsTo(Barber::class, 'preferred_barber_id');
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }
}
