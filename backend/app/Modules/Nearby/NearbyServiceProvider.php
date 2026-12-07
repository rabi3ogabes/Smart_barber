<?php

namespace App\Modules\Nearby;

use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Nearby\Listeners\AttributeBooking;
use App\Modules\Nearby\Models\NearbyZone;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Nearby alerts (ADR-021): opt-in geofence entries reported by the customer app, decided on the
 * server within the salon's limits and the platform ceilings. Gated by the `nearby_alerts` add-on.
 */
final class NearbyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['nearby_zone' => NearbyZone::class, 'nearby_settings' => Models\NearbySettings::class]);
        Event::listen(BookingCreated::class, [AttributeBooking::class, 'handle']);
    }
}
