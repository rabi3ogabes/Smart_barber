<?php

namespace App\Modules\Nearby\Listeners;

use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Nearby\Models\NearbyEvent;

/** A booking within 24 hours of a sent nearby alert is credited to that alert (for the report). */
final class AttributeBooking
{
    public function handle(BookingCreated $event): void
    {
        $booking = $event->booking;
        Tenancy::bypass(fn () => NearbyEvent::query()->where('salon_id', $booking->salon_id)->where('customer_id', $booking->customer_id)
            ->where('decision', NearbyEvent::SENT)->whereNull('booking_id')->where('entered_at', '>', now()->subDay())
            ->orderByDesc('id')->limit(1)->update(['booking_id' => $booking->id]));
    }
}
