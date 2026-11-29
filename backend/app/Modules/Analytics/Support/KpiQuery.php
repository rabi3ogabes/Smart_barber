<?php

namespace App\Modules\Analytics\Support;

use App\Core\Tenancy\Models\Salon;
use App\Modules\Analytics\Models\MetricDaily;
use App\Modules\Catalog\Models\Service;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every KPI the dashboard and the assistant show, read from `metrics_daily` (ADR-017). Numbers come
 * from these queries only (rule 10). Money is in minor units of the salon's currency.
 *
 * Scope: all branches (the salon rows), some branches (their branch rows), or one barber (their
 * barber rows — a barber sees only their own numbers).
 */
final class KpiQuery
{
    public const INACTIVE_DAYS = 45;

    /**
     * @param  list<int>|null  $branchIds  null = the whole salon
     */
    public function __construct(
        public readonly Salon $salon,
        public readonly DateRange $range,
        public readonly ?array $branchIds = null,
        public readonly ?int $barberId = null,
    ) {}

    /** @return Builder<MetricDaily> */
    private function rows(?DateRange $range = null): Builder
    {
        $r = $range ?? $this->range;
        $q = MetricDaily::query()->whereBetween('date', [$r->from, $r->to]);
        if ($this->barberId !== null) {
            $q->where('grain', MetricDaily::BARBER)->where('grain_id', $this->barberId);

            return $this->branchIds === null ? $q : $q->whereIn('branch_key', $this->branchIds);
        }

        return $this->branchIds === null ? $q->where('grain', MetricDaily::SALON) : $q->where('grain', MetricDaily::BRANCH)->whereIn('grain_id', $this->branchIds);
    }

    /**
     * Sums over the range, plus the derived rates.
     *
     * @return array<string, int|float|null>
     */
    public function totals(?DateRange $range = null): array
    {
        $select = implode(', ', array_map(fn (string $c) => "coalesce(sum({$c}), 0) as {$c}", MetricDaily::SUMS));
        $row = (array) ($this->rows($range)->toBase()->selectRaw($select)->first() ?? []);
        $t = array_map('intval', $row);

        $t['net_revenue_amount'] = ($t['revenue_amount'] ?? 0) - ($t['refunds_amount'] ?? 0);
        $t['utilisation_pct'] = self::pct($t['booked_minutes'] ?? 0, $t['available_minutes'] ?? 0);
        $due = ($t['bookings_total'] ?? 0) - ($t['bookings_cancelled'] ?? 0);
        $t['no_show_rate_pct'] = self::pct($t['bookings_no_show'] ?? 0, $due);
        $t['average_sale_amount'] = ($t['bookings_completed'] ?? 0) > 0 ? intdiv($t['revenue_amount'] ?? 0, $t['bookings_completed']) : null;

        return $t;
    }

    /**
     * This range against the previous one of the same length.
     *
     * @param  list<string>  $metrics
     * @return array<string, array{current: int|float|null, previous: int|float|null, change_pct: float|null}>
     */
    public function compare(array $metrics): array
    {
        $now = $this->totals();
        $before = $this->totals($this->range->previous());
        $out = [];
        foreach ($metrics as $m) {
            $c = $now[$m] ?? null;
            $p = $before[$m] ?? null;
            $out[$m] = ['current' => $c, 'previous' => $p, 'change_pct' => ($c === null || ! $p) ? null : round(($c - $p) * 100 / abs($p), 1)];
        }

        return $out;
    }

    /**
     * One point per day of the range (days without a row are zero).
     *
     * @param  list<string>  $metrics
     * @return list<array<string, int|string>>
     */
    public function series(array $metrics): array
    {
        $cols = implode(', ', array_map(fn (string $c) => "sum({$c}) as {$c}", $metrics));
        $byDate = $this->rows()->toBase()->selectRaw("date, {$cols}")->groupBy('date')->get()->keyBy(fn ($r) => substr((string) $r->date, 0, 10));

        return array_map(function (string $d) use ($byDate, $metrics) {
            $point = ['date' => $d];
            foreach ($metrics as $m) {
                $point[$m] = (int) ($byDate[$d]->{$m} ?? 0);
            }

            return $point;
        }, $this->range->dates());
    }

    /** @return array{completed: int, cancelled: int, no_show: int, upcoming_or_open: int, total: int} */
    public function bookingsByStatus(): array
    {
        $t = $this->totals();

        return [
            'completed' => (int) $t['bookings_completed'], 'cancelled' => (int) $t['bookings_cancelled'], 'no_show' => (int) $t['bookings_no_show'],
            'upcoming_or_open' => (int) ($t['bookings_total'] - $t['bookings_completed'] - $t['bookings_cancelled'] - $t['bookings_no_show']),
            'total' => (int) $t['bookings_total'],
        ];
    }

    /**
     * Services by revenue or by units sold.
     *
     * @return list<array{id: string|null, name: array<string, string>|null, revenue_amount: int, count: int}>
     */
    public function topServices(string $by = 'revenue', int $limit = 5): array
    {
        $q = MetricDaily::query()->where('grain', MetricDaily::SERVICE)->whereBetween('date', [$this->range->from, $this->range->to]);
        if ($this->branchIds !== null) {
            $q->whereIn('branch_key', $this->branchIds);
        }
        $rows = $q->toBase()->selectRaw('grain_id, sum(revenue_amount) as revenue, sum(items_sold) as units')->groupBy('grain_id')
            ->orderByDesc($by === 'count' ? 'units' : 'revenue')->orderBy('grain_id')->limit(max(1, min(20, $limit)))->get();
        $services = Service::withTrashed()->whereIn('id', $rows->pluck('grain_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'id' => $services->get($r->grain_id)?->public_id,
            'name' => $services->get($r->grain_id)?->getTranslations('name'),
            'revenue_amount' => (int) $r->revenue,
            'count' => (int) $r->units,
        ])->values()->all();
    }

    /**
     * Each barber's numbers (revenue, customers, bookings, utilisation, no-shows, rating). Commission
     * is null: the commission module isn't built yet.
     *
     * @return list<array<string, mixed>>
     */
    public function barbers(): array
    {
        $q = MetricDaily::query()->where('grain', MetricDaily::BARBER)->whereBetween('date', [$this->range->from, $this->range->to]);
        if ($this->branchIds !== null) {
            $q->whereIn('branch_key', $this->branchIds);
        }
        if ($this->barberId !== null) {
            $q->where('grain_id', $this->barberId);
        }
        $rows = $q->toBase()->selectRaw('grain_id, sum(revenue_amount) as revenue, sum(tips_amount) as tips, sum(customers_served) as served,
            sum(bookings_total) as total, sum(bookings_completed) as completed, sum(bookings_cancelled) as cancelled, sum(bookings_no_show) as no_show,
            sum(booked_minutes) as booked, sum(available_minutes) as available')->groupBy('grain_id')->orderByDesc('revenue')->orderBy('grain_id')->get();
        $barbers = Barber::withTrashed()->whereIn('id', $rows->pluck('grain_id'))->get()->keyBy('id');

        return $rows->map(function ($r) use ($barbers) {
            $b = $barbers->get($r->grain_id);

            return [
                'id' => $b?->public_id,
                'name' => $b?->getTranslations('display_name'),
                'revenue_amount' => (int) $r->revenue,
                'tips_amount' => (int) $r->tips,
                'customers_served' => (int) $r->served,
                'bookings_completed' => (int) $r->completed,
                'bookings_no_show' => (int) $r->no_show,
                'utilisation_pct' => self::pct((int) $r->booked, (int) $r->available),
                'no_show_rate_pct' => self::pct((int) $r->no_show, (int) $r->total - (int) $r->cancelled),
                'rating' => $b?->rating_avg === null ? null : (float) $b->rating_avg,
                'rating_count' => (int) ($b->rating_count ?? 0),
                'commission_amount' => null,
            ];
        })->values()->all();
    }

    /**
     * New and returning customers in the range (from the aggregates) and inactive customers today
     * (a live count: served before, but not in the last N days).
     *
     * @return array{new: int, returning: int, inactive: int, inactive_days: int}
     */
    public function customerMix(int $inactiveDays = self::INACTIVE_DAYS): array
    {
        $t = $this->totals();

        return ['new' => (int) $t['new_customers'], 'returning' => (int) $t['returning_customers'], 'inactive' => $this->inactiveCount($inactiveDays), 'inactive_days' => $inactiveDays];
    }

    public function inactiveCount(int $days = self::INACTIVE_DAYS): int
    {
        $cutoff = CarbonImmutable::now()->subDays(max(1, $days));
        $q = DB::table('bookings')->where('salon_id', $this->salon->id)->where('status', 'completed');
        if ($this->branchIds !== null) {
            $q->whereIn('branch_id', $this->branchIds);
        }
        if ($this->barberId !== null) {
            $q->where('barber_id', $this->barberId);
        }

        return (int) DB::query()->fromSub($q->selectRaw('customer_id, max(starts_at) as last_at')->groupBy('customer_id'), 'v')
            ->join('customers', 'customers.id', '=', 'v.customer_id')->where('customers.salon_id', $this->salon->id)->whereNull('customers.deleted_at')
            ->where('v.last_at', '<', $cutoff)->count();
    }

    /**
     * Loyalty points and punches issued and redeemed (salon-wide; loyalty isn't per branch).
     *
     * @return array{points_issued: int, points_redeemed: int, punches_issued: int, redemptions: int}
     */
    public function loyalty(): array
    {
        $r = MetricDaily::query()->where('grain', MetricDaily::SALON)->whereBetween('date', [$this->range->from, $this->range->to])->toBase()
            ->selectRaw('coalesce(sum(loyalty_points_issued),0) a, coalesce(sum(loyalty_points_redeemed),0) b, coalesce(sum(loyalty_punches_issued),0) c, coalesce(sum(loyalty_redemptions),0) d')->first();

        return ['points_issued' => (int) ($r->a ?? 0), 'points_redeemed' => (int) ($r->b ?? 0), 'punches_issued' => (int) ($r->c ?? 0), 'redemptions' => (int) ($r->d ?? 0)];
    }

    /**
     * Members and monthly recurring revenue on the last day of the range that has a row
     * (salon-wide).
     *
     * @return array{active_members: int, mrr_amount: int, as_of: string|null}
     */
    public function memberships(): array
    {
        $row = MetricDaily::query()->where('grain', MetricDaily::SALON)->where('date', '<=', $this->range->to)->orderByDesc('date')->first();

        return ['active_members' => (int) ($row->active_members ?? 0), 'mrr_amount' => (int) ($row->membership_mrr_amount ?? 0), 'as_of' => $row?->date->format('Y-m-d')];
    }

    /** When the numbers were last rebuilt (null: never). */
    public function computedAt(): ?string
    {
        $at = MetricDaily::query()->max('computed_at');

        return $at === null ? null : CarbonImmutable::parse((string) $at)->toIso8601ZuluString();
    }

    public static function pct(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part * 100 / $whole, 1) : null;
    }
}
