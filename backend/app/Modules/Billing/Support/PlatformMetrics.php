<?php

namespace App\Modules\Billing\Support;

use App\Modules\Billing\Models\SalonSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The Super Admin overview (ADR-019). Every number is a database query over the ledgers and
 * tables (rule 10); nothing is estimated.
 *
 * MRR: for each live paid subscription (active, past_due, grace), its recurring price (plan +
 * add-ons) divided by its period in months, per currency. ARR = 12 × MRR. Churn (30 days):
 * subscriptions that ended (cancelled or suspended) in the window ÷ paid subscriptions at its start.
 * Trial conversion (90 days): trials that ended in the window and have a paid invoice ÷ trials that
 * ended in the window.
 */
final class PlatformMetrics
{
    /** @return array<string, mixed> */
    public static function overview(): array
    {
        $now = now()->utc();
        $d30 = $now->copy()->subDays(30);
        $month = $now->copy()->startOfMonth();

        $mrr = [];
        foreach (SalonSubscription::query()->whereIn('status', [SalonSubscription::ACTIVE, SalonSubscription::PAST_DUE, SalonSubscription::GRACE])->get() as $s) {
            $recurring = $s->price_amount + (int) DB::table('subscription_addons')->where('subscription_id', $s->id)->whereNull('ended_at')->sum('price_amount');
            $mrr[$s->currency] = ($mrr[$s->currency] ?? 0) + intdiv($recurring + intdiv($s->period_months, 2), max(1, $s->period_months));
        }

        $ended = SalonSubscription::query()->where(fn ($q) => $q->where('cancelled_at', '>=', $d30)->orWhere('suspended_at', '>=', $d30))->count();
        $paidAtStart = SalonSubscription::query()->where('created_at', '<', $d30)->where(fn ($q) => $q->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<', $d30))
            ->where(fn ($q) => $q->whereNull('cancelled_at')->orWhere('cancelled_at', '>=', $d30))->count();

        $trialsEnded = SalonSubscription::query()->whereNotNull('trial_ends_at')->whereBetween('trial_ends_at', [$now->copy()->subDays(90), $now])->pluck('id');
        $converted = $trialsEnded->isEmpty() ? 0 : DB::table('platform_invoices')->whereIn('subscription_id', $trialsEnded)->where('status', 'paid')->where('total_amount', '>', 0)->distinct()->count('subscription_id');

        $sum = fn (string $meter) => (int) DB::table('usage_records')->where('meter', $meter)->where('occurred_at', '>=', $d30)->sum('quantity');
        /** @param Collection<int, \stdClass> $rows */
        $money = fn (Collection $rows): array => $rows->map(fn (\stdClass $r) => BillingPresenter::money((int) $r->total, (string) $r->currency))->values()->all();

        return [
            'salons' => [
                'total' => DB::table('salons')->whereNull('deleted_at')->count(),
                'active' => DB::table('salons')->whereNull('deleted_at')->where('status', 'active')->count(),
                'suspended' => DB::table('salons')->whereNull('deleted_at')->where('status', 'suspended')->count(),
                'new_this_month' => DB::table('salons')->whereNull('deleted_at')->where('created_at', '>=', $month)->count(),
            ],
            'subscriptions' => DB::table('salon_subscriptions as s')->whereRaw('s.id = (select max(id) from salon_subscriptions x where x.salon_id = s.salon_id)')
                ->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
            'mrr' => array_map(fn (string $c, int $v) => BillingPresenter::money($v, $c), array_keys($mrr), array_values($mrr)),
            'arr' => array_map(fn (string $c, int $v) => BillingPresenter::money($v * 12, $c), array_keys($mrr), array_values($mrr)),
            'churn_bp' => $paidAtStart === 0 ? null : intdiv($ended * 10000, $paidAtStart),
            'churned_30d' => $ended,
            'trials' => ['active' => SalonSubscription::query()->where('status', SalonSubscription::TRIALING)->count(), 'ended_90d' => $trialsEnded->count(),
                'converted_90d' => $converted, 'conversion_bp' => $trialsEnded->isEmpty() ? null : intdiv($converted * 10000, $trialsEnded->count())],
            'bookings_30d' => DB::table('bookings')->where('created_at', '>=', $d30)->count(),
            'payments_30d' => $money(DB::table('payments')->where('status', 'succeeded')->where('kind', 'payment')->where('created_at', '>=', $d30)
                ->select('currency', DB::raw('sum(amount) as total'))->groupBy('currency')->get()),
            'platform_revenue_30d' => $money(DB::table('platform_invoices')->where('status', 'paid')->where('paid_at', '>=', $d30)
                ->select('currency', DB::raw('sum(total_amount) as total'))->groupBy('currency')->get()),
            'ai_generations_30d' => $sum('ai_generation'),
            'assistant_questions_30d' => $sum('assistant_question'),
            'whatsapp_messages_30d' => $sum('whatsapp_message'),
            'storage_bytes' => (int) DB::table('media')->whereNull('deleted_at')->sum('size_bytes'),
            'api_requests_30d' => (int) DB::table('api_usage_daily')->where('day', '>=', $d30->toDateString())->sum('requests'),
            'open_invoices' => $money(DB::table('platform_invoices')->where('status', 'open')->select('currency', DB::raw('sum(total_amount) as total'))->groupBy('currency')->get()),
        ];
    }
}
