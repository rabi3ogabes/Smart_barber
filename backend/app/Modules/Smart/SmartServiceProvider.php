<?php

namespace App\Modules\Smart;

use App\Modules\Booking\Events\BookingChanged;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Smart\Listeners\SmartListeners;
use App\Modules\Smart\Models\QueueEntry;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Smart module (L6): rebooking predictions and reminders, barber matching, the walk-in queue
 * (ADR-015).
 */
final class SmartServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['queue_entry' => QueueEntry::class]);
        Event::listen(BookingCreated::class, [SmartListeners::class, 'bookingCreated']);
        Event::listen(BookingChanged::class, [SmartListeners::class, 'bookingChanged']);
    }
}
