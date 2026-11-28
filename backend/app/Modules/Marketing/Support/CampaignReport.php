<?php

namespace App\Modules\Marketing\Support;

use App\Core\Money\Money;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Marketing\Models\Campaign;
use Illuminate\Support\Facades\DB;

/**
 * What a campaign did, counted from its recipients and their message logs: sent, delivered,
 * read, clicked, suppressed (with reasons), capped, failed, and the bookings it led to within
 * its attribution window — overall and per A/B variant. Database counts only (rule 10).
 */
final class CampaignReport
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Campaign $c): array
    {
        $rows = DB::table('campaign_recipients as r')->leftJoin('notification_logs as l', 'l.id', '=', 'r.notification_log_id')
            ->leftJoin('bookings as b', 'b.id', '=', 'r.attributed_booking_id')
            ->where('r.campaign_id', $c->id)
            ->groupBy('r.variant')
            ->selectRaw("r.variant,
                count(*) as recipients,
                sum(r.status = 'sent') as sent,
                sum(l.status in ('delivered', 'read')) as delivered,
                sum(l.status = 'read') as read_count,
                sum(l.status = 'failed') as failed,
                sum(r.status = 'suppressed') as suppressed,
                sum(r.status = 'capped') as capped,
                sum(r.clicked_at is not null) as clicked,
                sum(r.attributed_booking_id is not null) as bookings,
                coalesce(sum(b.total_amount), 0) as booked_amount")
            ->get();
        $currency = (string) Salon::query()->whereKey($c->salon_id)->value('currency');
        $shape = fn ($r) => [
            'recipients' => (int) $r->recipients,
            'sent' => (int) $r->sent,
            'delivered' => (int) $r->delivered,
            'read' => (int) $r->read_count,
            'failed' => (int) $r->failed,
            'suppressed' => (int) $r->suppressed,
            'capped' => (int) $r->capped,
            'clicked' => (int) $r->clicked,
            'bookings' => (int) $r->bookings,
            'booked_amount' => Money::ofMinor((int) $r->booked_amount, $currency ?: 'QAR')->toArray(),
        ];
        $variants = $rows->mapWithKeys(fn ($r) => [$r->variant => $shape($r)]);
        $total = (object) array_merge(...array_map(fn ($k) => [$k => $rows->sum($k)], ['recipients', 'sent', 'delivered', 'read_count', 'failed', 'suppressed', 'capped', 'clicked', 'bookings', 'booked_amount']));
        $reasons = DB::table('campaign_recipients')->where('campaign_id', $c->id)->whereIn('status', ['suppressed', 'capped'])
            ->groupBy('reason')->selectRaw('reason, count(*) as n')->pluck('n', 'reason')->map(fn ($n) => (int) $n);

        return ['total' => $shape($total), 'variants' => $variants->all(), 'reasons' => $reasons->all(), 'attribution_days' => $c->attribution_days];
    }
}
