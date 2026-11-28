<?php

namespace App\Modules\Smart\Models;

use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One "time for your next cut?" reminder that was sent, and what happened next.
 *
 * @property int $id
 * @property int $customer_id
 * @property Carbon $predicted_for
 * @property Carbon $sent_at
 * @property string $outcome pending, booked, snoozed, ignored
 * @property Carbon|null $snoozed_until
 * @property int|null $booking_id
 */
class RebookingReminder extends Model
{
    use BelongsToSalon;

    public const PENDING = 'pending';

    public const BOOKED = 'booked';

    public const SNOOZED = 'snoozed';

    public const IGNORED = 'ignored';

    protected $fillable = ['customer_id', 'predicted_for', 'sent_at', 'outcome', 'snoozed_until', 'booking_id'];

    protected function casts(): array
    {
        return ['predicted_for' => 'date', 'sent_at' => 'datetime', 'snoozed_until' => 'date'];
    }
}
