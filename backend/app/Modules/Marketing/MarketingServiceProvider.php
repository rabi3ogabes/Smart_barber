<?php

namespace App\Modules\Marketing;

use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Marketing\Listeners\AttributeBooking;
use App\Modules\Marketing\Models\AutomationRule;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\OfferCode;
use App\Modules\Marketing\Models\Segment;
use App\Modules\Pos\Events\PosOrderCompleted;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Marketing module (L8): segments, approved campaigns, offer codes, automation, attribution (ADR-016).
 */
final class MarketingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['campaign' => Campaign::class, 'segment' => Segment::class, 'offer_code' => OfferCode::class, 'automation_rule' => AutomationRule::class]);
        Event::listen(BookingCreated::class, [AttributeBooking::class, 'booking']);
        Event::listen(PosOrderCompleted::class, [AttributeBooking::class, 'sale']);
    }
}
