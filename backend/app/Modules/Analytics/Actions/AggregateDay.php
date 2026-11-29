<?php

namespace App\Modules\Analytics\Actions;

use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Analytics\Models\MetricDaily;
use App\Modules\Staff\Models\Barber;
use App\Modules\Staff\Schedule\ScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds one local day of `metrics_daily` for a salon from the ledgers (ADR-017). Idempotent:
 * the day's rows are replaced in one transaction, so it can run every few minutes for "today" and
 * again for any past day.
 *
 * Definitions (the same everywhere the numbers are shown):
 * - revenue: line totals of completed sales (services, add-ons, products, memberships; after
 *   discounts, incl. tax) on the day the sale completed; tips and balance-due lines are excluded.
 *   Refunds are counted on the day they were paid out (salon and branch rows).
 * - bookings: by the appointment's start; booked minutes = every booking that wasn't cancelled.
 * - available minutes: each barber's working time at the branch (hours, overrides, breaks and
 *   approved time off — the booking engine's own schedule).
 * - customers: a visit is a completed booking. New = the customer's first completed booking at
 *   the salon; returning = everyone else served that day.
 * - loyalty and memberships: salon rows only (they don't belong to a branch).
 */
final class AggregateDay
{
    public function __construct(private readonly ScheduleService $schedules) {}

    /** @return int rows written */
    public function __invoke(Salon $salon, string $date): int
    {
        $rows = [];
        $branches = Branch::withTrashed()->where('salon_id', $salon->id)->get();
        $salonWindow = $this->window($date, $salon->timezone ?: 'Asia/Qatar');
        $salonAvailable = 0;

        foreach ($branches as $branch) {
            $window = $this->window($date, $branch->timezone ?: ($salon->timezone ?: 'Asia/Qatar'));
            $barberAvailable = $this->availableByBarber($branch, $date);
            $salonAvailable += array_sum($barberAvailable);
            $m = $this->measure($salon, $window, $branch->id);
            if (array_sum($m) === 0 && array_sum($barberAvailable) === 0) {
                continue; // nothing happened and nobody worked: no row
            }
            $rows[] = $this->row($salon, $date, MetricDaily::BRANCH, $branch->id, $branch->id, $m + ['available_minutes' => array_sum($barberAvailable)]);

            foreach ($this->byBarber($salon, $window, $branch->id, $barberAvailable) as $barberId => $bm) {
                $rows[] = $this->row($salon, $date, MetricDaily::BARBER, $barberId, $branch->id, $bm);
            }
            foreach ($this->byService($salon, $window, $branch->id) as $serviceId => $sm) {
                $rows[] = $this->row($salon, $date, MetricDaily::SERVICE, $serviceId, $branch->id, $sm);
            }
        }

        $salonRow = $this->measure($salon, $salonWindow, null) + ['available_minutes' => $salonAvailable] + $this->loyalty($salon, $salonWindow) + $this->memberships($salon, $date);
        $rows[] = $this->row($salon, $date, MetricDaily::SALON, 0, 0, $salonRow);

        DB::transaction(function () use ($salon, $date, $rows): void {
            DB::table('metrics_daily')->where('salon_id', $salon->id)->where('date', $date)->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('metrics_daily')->insert($chunk);
            }
        });

        return count($rows);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} UTC [start, end) of the local day */
    private function window(string $date, string $tz): array
    {
        $start = CarbonImmutable::parse($date, $tz)->startOfDay();

        return [$start->utc(), $start->addDay()->utc()];
    }

    private function t(string $table, Salon $salon): Builder
    {
        return DB::table($table)->where("{$table}.salon_id", $salon->id);
    }

    /**
     * Sales, refunds, bookings and customers for a branch (or the whole salon).
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $w
     * @return array<string, int>
     */
    private function measure(Salon $salon, array $w, ?int $branchId): array
    {
        $branch = fn (Builder $q, string $col) => $branchId === null ? $q : $q->where($col, $branchId);

        $lines = $branch($this->t('pos_order_items', $salon)->join('pos_orders', 'pos_orders.id', '=', 'pos_order_items.pos_order_id'), 'pos_orders.branch_id')
            ->whereNotNull('pos_orders.completed_at')->where('pos_orders.completed_at', '>=', $w[0])->where('pos_orders.completed_at', '<', $w[1]);
        $revenue = (int) (clone $lines)->whereNotIn('pos_order_items.type', ['tip', 'due'])->sum('pos_order_items.line_total');
        $items = (int) (clone $lines)->whereIn('pos_order_items.type', ['service', 'addon', 'product'])->sum('pos_order_items.quantity');
        $tips = (int) (clone $lines)->where('pos_order_items.type', 'tip')->sum('pos_order_items.line_total');
        $refunds = (int) -$branch($this->t('payments', $salon), 'payments.branch_id')->where('status', 'succeeded')->where('amount', '<', 0)
            ->where('succeeded_at', '>=', $w[0])->where('succeeded_at', '<', $w[1])->sum('amount');

        $bookings = $branch($this->t('bookings', $salon), 'bookings.branch_id')->where('starts_at', '>=', $w[0])->where('starts_at', '<', $w[1]);
        $status = (clone $bookings)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $booked = (int) (clone $bookings)->where('status', '!=', 'cancelled')->sum(DB::raw('TIMESTAMPDIFF(MINUTE, starts_at, ends_at)'));

        [$served, $new] = $this->customers($salon, (clone $bookings)->where('status', 'completed'));

        return [
            'revenue_amount' => $revenue, 'tips_amount' => $tips, 'refunds_amount' => $refunds, 'items_sold' => $items,
            'bookings_total' => (int) $status->sum(), 'bookings_completed' => (int) ($status['completed'] ?? 0),
            'bookings_cancelled' => (int) ($status['cancelled'] ?? 0), 'bookings_no_show' => (int) ($status['no_show'] ?? 0),
            'booked_minutes' => $booked, 'customers_served' => $served, 'new_customers' => $new, 'returning_customers' => $served - $new,
        ];
    }

    /**
     * Distinct customers with a completed booking in [$completed], and how many of them had never
     * completed one at the salon before.
     *
     * @return array{0: int, 1: int}
     */
    private function customers(Salon $salon, Builder $completed): array
    {
        $firstToday = (clone $completed)->selectRaw('customer_id, min(starts_at) as first_at')->groupBy('customer_id')->pluck('first_at', 'customer_id');
        if ($firstToday->isEmpty()) {
            return [0, 0];
        }
        $everFirst = $this->t('bookings', $salon)->where('status', 'completed')->whereIn('customer_id', $firstToday->keys())
            ->selectRaw('customer_id, min(starts_at) as first_at')->groupBy('customer_id')->pluck('first_at', 'customer_id');
        $new = $firstToday->filter(fn ($at, $id) => (string) ($everFirst[$id] ?? $at) === (string) $at)->count();

        return [$firstToday->count(), $new];
    }

    /** @return array<int, int> barber id => working minutes at the branch that day */
    private function availableByBarber(Branch $branch, string $date): array
    {
        $out = [];
        $barbers = Barber::withTrashed()->whereHas('branches', fn ($q) => $q->whereKey($branch->id))->get();
        foreach ($barbers as $barber) {
            $minutes = 0;
            foreach ($this->schedules->workingIntervals($barber, $branch, $date, $date) as $interval) {
                $minutes += $interval->minutes();
            }
            if ($minutes > 0) {
                $out[$barber->id] = $minutes;
            }
        }

        return $out;
    }

    /**
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $w
     * @param  array<int, int>  $available
     * @return array<int, array<string, int>>
     */
    private function byBarber(Salon $salon, array $w, int $branchId, array $available): array
    {
        $out = [];
        $blank = fn () => ['revenue_amount' => 0, 'tips_amount' => 0, 'items_sold' => 0, 'bookings_total' => 0, 'bookings_completed' => 0, 'bookings_cancelled' => 0,
            'bookings_no_show' => 0, 'booked_minutes' => 0, 'available_minutes' => 0, 'customers_served' => 0];

        $lines = $this->t('pos_order_items', $salon)->join('pos_orders', 'pos_orders.id', '=', 'pos_order_items.pos_order_id')
            ->where('pos_orders.branch_id', $branchId)->whereNotNull('pos_order_items.barber_id')->whereNotNull('pos_orders.completed_at')
            ->where('pos_orders.completed_at', '>=', $w[0])->where('pos_orders.completed_at', '<', $w[1])
            ->selectRaw("pos_order_items.barber_id as id,
                sum(case when pos_order_items.type not in ('tip','due') then pos_order_items.line_total else 0 end) as revenue,
                sum(case when pos_order_items.type = 'tip' then pos_order_items.line_total else 0 end) as tips,
                sum(case when pos_order_items.type in ('service','addon','product') then pos_order_items.quantity else 0 end) as items")
            ->groupBy('pos_order_items.barber_id')->get();
        foreach ($lines as $l) {
            $out[(int) $l->id] = ['revenue_amount' => (int) $l->revenue, 'tips_amount' => (int) $l->tips, 'items_sold' => (int) $l->items] + $blank();
        }

        $bookings = $this->t('bookings', $salon)->where('branch_id', $branchId)->where('starts_at', '>=', $w[0])->where('starts_at', '<', $w[1])
            ->selectRaw("barber_id as id, count(*) as total,
                sum(status = 'completed') as completed, sum(status = 'cancelled') as cancelled, sum(status = 'no_show') as no_show,
                sum(case when status <> 'cancelled' then TIMESTAMPDIFF(MINUTE, starts_at, ends_at) else 0 end) as minutes,
                count(distinct case when status = 'completed' then customer_id end) as served")
            ->groupBy('barber_id')->get();
        foreach ($bookings as $b) {
            $out[(int) $b->id] = array_merge($out[(int) $b->id] ?? $blank(), [
                'bookings_total' => (int) $b->total, 'bookings_completed' => (int) $b->completed, 'bookings_cancelled' => (int) $b->cancelled,
                'bookings_no_show' => (int) $b->no_show, 'booked_minutes' => (int) $b->minutes, 'customers_served' => (int) $b->served,
            ]);
        }
        foreach ($available as $id => $minutes) {
            $out[$id] = array_merge($out[$id] ?? $blank(), ['available_minutes' => $minutes]);
        }

        return $out;
    }

    /**
     * Services sold (by catalogue service): revenue and units.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $w
     * @return array<int, array<string, int>>
     */
    private function byService(Salon $salon, array $w, int $branchId): array
    {
        return $this->t('pos_order_items', $salon)->join('pos_orders', 'pos_orders.id', '=', 'pos_order_items.pos_order_id')
            ->where('pos_orders.branch_id', $branchId)->where('pos_order_items.type', 'service')->whereNotNull('pos_order_items.item_id')
            ->whereNotNull('pos_orders.completed_at')->where('pos_orders.completed_at', '>=', $w[0])->where('pos_orders.completed_at', '<', $w[1])
            ->selectRaw('pos_order_items.item_id as id, sum(pos_order_items.line_total) as revenue, sum(pos_order_items.quantity) as units')
            ->groupBy('pos_order_items.item_id')->get()
            ->mapWithKeys(fn ($r) => [(int) $r->id => ['revenue_amount' => (int) $r->revenue, 'items_sold' => (int) $r->units]])->all();
    }

    /**
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $w
     * @return array<string, int>
     */
    private function loyalty(Salon $salon, array $w): array
    {
        $tx = $this->t('loyalty_transactions', $salon)->where('created_at', '>=', $w[0])->where('created_at', '<', $w[1]);

        return [
            'loyalty_points_issued' => (int) (clone $tx)->where('type', 'earn')->where('points', '>', 0)->sum('points'),
            'loyalty_points_redeemed' => (int) -(clone $tx)->where('type', 'redeem')->where('points', '<', 0)->sum('points'),
            'loyalty_punches_issued' => (int) (clone $tx)->where('type', 'earn')->sum('punches'),
            'loyalty_redemptions' => (clone $tx)->where('type', 'redeem')->count(),
        ];
    }

    /**
     * Members on that day and their monthly-equivalent price (quarterly ÷ 3, yearly ÷ 12).
     *
     * @return array<string, int>
     */
    private function memberships(Salon $salon, string $date): array
    {
        $active = $this->t('customer_memberships', $salon)->join('membership_plans', 'membership_plans.id', '=', 'customer_memberships.plan_id')
            ->whereIn('customer_memberships.status', ['active', 'paused'])->where('customer_memberships.starts_on', '<=', $date)->where('customer_memberships.ends_on', '>=', $date)
            ->get(['customer_memberships.price_snapshot', 'membership_plans.period']);
        $mrr = $active->sum(fn ($m) => intdiv((int) $m->price_snapshot, match ($m->period) {
            'quarterly' => 3, 'yearly' => 12, default => 1,
        }));

        return ['active_members' => $active->count(), 'membership_mrr_amount' => (int) $mrr];
    }

    /**
     * @param  array<string, int>  $m
     * @return array<string, mixed>
     */
    private function row(Salon $salon, string $date, string $grain, int $grainId, int $branchKey, array $m): array
    {
        $row = ['salon_id' => $salon->id, 'date' => $date, 'grain' => $grain, 'grain_id' => $grainId, 'branch_key' => $branchKey, 'currency' => $salon->currency, 'computed_at' => now()];
        foreach ([...MetricDaily::SUMS, 'active_members', 'membership_mrr_amount'] as $col) {
            $row[$col] = (int) ($m[$col] ?? 0);
        }

        return $row;
    }
}
