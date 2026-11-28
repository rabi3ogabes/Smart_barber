<?php

namespace App\Modules\Smart\Listeners;

use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Events\BookingChanged;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Models\Booking;
use App\Modules\Smart\Actions\ManageQueue;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Smart\Models\RebookingReminder;
use App\Modules\Smart\Support\QueueEstimator;

/**
 * Booking events the smart features react to: a new booking marks a recent rebooking reminder as
 * "booked" (so the salon sees what reminders achieve); any change to a branch's bookings
 * re-estimates that branch's walk-in queue.
 */
final class SmartListeners
{
    public function bookingCreated(BookingCreated $event): void
    {
        $booking = $event->booking;
        $this->inSalon($booking->salon_id, function () use ($booking) {
            RebookingReminder::query()->where('customer_id', $booking->customer_id)
                ->whereIn('outcome', [RebookingReminder::PENDING, RebookingReminder::SNOOZED])
                ->where('sent_at', '>=', now()->subDays(30))
                ->latest('id')->limit(1)
                ->update(['outcome' => RebookingReminder::BOOKED, 'booking_id' => $booking->id]);
        });
    }

    public function bookingChanged(BookingChanged $event): void
    {
        $salon = Salon::query()->where('public_id', $event->salonId)->first();
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () use ($event) {
            $booking = Booking::query()->where('public_id', $event->bookingId)->first();
            if ($booking !== null) {
                app(ManageQueue::class)->syncFromBooking($booking);
            }
            $branch = Branch::query()->where('public_id', $event->branchId)->first();
            if ($branch !== null && QueueEntry::query()->where('branch_id', $branch->id)->whereIn('status', QueueEntry::OPEN)->exists()) {
                app(QueueEstimator::class)->recalculate($branch);
            }
        });
    }

    private function inSalon(int $salonId, callable $work): void
    {
        $salon = Salon::query()->find($salonId);
        if ($salon !== null) {
            Tenancy::runAs($salon, $work);
        }
    }
}
