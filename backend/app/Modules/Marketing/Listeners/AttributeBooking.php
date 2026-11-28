<?php

namespace App\Modules\Marketing\Listeners;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Marketing\Actions\OfferCodes;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Pos\Events\PosOrderCompleted;

/**
 * Attribution: a booking made within a campaign's attribution window after it reached the
 * customer is credited to the most recent such campaign (once). Completed sales record their
 * offer-code redemptions.
 */
final class AttributeBooking
{
    public function booking(BookingCreated $e): void
    {
        $b = $e->booking;
        $salon = Salon::query()->find($b->salon_id);
        if ($salon === null) {
            return;
        }
        Tenancy::runAs($salon, function () use ($b) {
            $r = CampaignRecipient::query()->where('campaign_recipients.customer_id', $b->customer_id)->where('campaign_recipients.status', 'sent')->whereNull('campaign_recipients.attributed_booking_id')
                ->join('campaigns', 'campaigns.id', '=', 'campaign_recipients.campaign_id')
                ->whereRaw('campaign_recipients.sent_at >= DATE_SUB(?, INTERVAL campaigns.attribution_days DAY)', [now()])
                ->orderByDesc('campaign_recipients.sent_at')->select('campaign_recipients.*')->first();
            $r?->forceFill(['attributed_booking_id' => $b->id, 'attributed_at' => now()])->save();
        });
    }

    public function sale(PosOrderCompleted $e): void
    {
        $salon = Salon::query()->find($e->order->salon_id);
        if ($salon !== null) {
            Tenancy::runAs($salon, fn () => app(OfferCodes::class)->redeem($e->order));
        }
    }
}
