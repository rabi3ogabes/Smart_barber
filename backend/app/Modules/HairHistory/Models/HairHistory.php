<?php

namespace App\Modules\HairHistory\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Booking\Models\Booking;
use App\Modules\Customer\Models\Customer;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * What was done on one visit: styles, guard numbers, length, products, notes (private for staff,
 * visible to the customer) and consented photos. One per booking.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property int $customer_id
 * @property int|null $booking_id
 * @property int|null $barber_id
 * @property int|null $hair_style_id
 * @property int|null $beard_style_id
 * @property array<string, int|float|string>|null $guard_numbers
 * @property string|null $length_notes
 * @property list<string>|null $products_used
 * @property string|null $notes_private
 * @property string|null $notes_visible
 * @property Carbon $created_at
 */
class HairHistory extends Model
{
    use BelongsToSalon, HasPublicId, SoftDeletes;

    protected $table = 'customer_hair_history';

    protected $fillable = ['customer_id', 'booking_id', 'barber_id', 'hair_style_id', 'beard_style_id', 'guard_numbers', 'length_notes', 'products_used', 'notes_private', 'notes_visible'];

    protected function casts(): array
    {
        return ['guard_numbers' => 'array', 'products_used' => 'array'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Barber, $this> */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class)->withTrashed();
    }

    /** @return BelongsTo<HaircutStyle, $this> */
    public function hairStyle(): BelongsTo
    {
        return $this->belongsTo(HaircutStyle::class, 'hair_style_id')->withTrashed();
    }

    /** @return BelongsTo<HaircutStyle, $this> */
    public function beardStyle(): BelongsTo
    {
        return $this->belongsTo(HaircutStyle::class, 'beard_style_id')->withTrashed();
    }

    /** @return HasMany<HairHistoryPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(HairHistoryPhoto::class)->orderBy('id');
    }
}
