<?php

namespace App\Modules\Assistant\Tools;

use App\Core\Features\Feature;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Analytics\Support\AnalyticsView;
use App\Modules\Analytics\Support\DateRange;
use App\Modules\Analytics\Support\KpiQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The assistant's fixed library of safe, parameterised queries (ADR-017). The model only picks a
 * tool and its parameters; each tool runs a known query through `KpiQuery` (or one bounded raw
 * query), inside the asking user's tenancy and analytics permissions. Nothing here takes SQL,
 * column names or salon ids from the model.
 *
 * Every result carries `metric`, `range` and `branch`, so the answer can show where each number
 * came from. Money is written out ("QAR 6,000.00") so the model can quote it exactly.
 */
final class ToolRegistry
{
    /** Tools that need `analytics.financial`. */
    public const FINANCIAL = ['revenue_by_period', 'membership_summary'];

    public const SUGGESTIONS = ['create_campaign', 'build_inactive_segment', 'open_reports', 'open_sales_report', 'open_offer_codes'];

    /** @var list<array{label: string, action: string, url: string}> */
    public array $suggestions = [];

    /** @var list<array{metric: string, from: string|null, to: string|null, branch: string|null}> */
    public array $sources = [];

    public function __construct(private readonly AnalyticsView $base) {}

    /** @return list<array{name: string, description: string, input_schema: array<string, mixed>}> */
    public function definitions(): array
    {
        $period = [
            'period' => ['type' => 'string', 'enum' => [...DateRange::PRESETS, 'last_month', 'custom'], 'description' => 'today, 7d (last 7 days), 30d, month (this month to date), year (to date), last_month, or custom with from/to.'],
            'from' => ['type' => 'string', 'description' => 'Y-m-d, only with period=custom'],
            'to' => ['type' => 'string', 'description' => 'Y-m-d, only with period=custom'],
            'branch' => ['type' => 'string', 'description' => 'A branch id from the list in the instructions; omit for all branches.'],
        ];
        $schema = fn (array $props = [], array $required = []) => ['type' => 'object', 'properties' => $period + $props, 'required' => $required, 'additionalProperties' => false];

        return [
            ['name' => 'revenue_by_period', 'description' => 'Sales revenue for a period with the previous period of the same length: revenue, refunds, net, tips, average sale, change %.', 'input_schema' => $schema()],
            ['name' => 'bookings_summary', 'description' => 'Bookings by status (completed, cancelled, no-show), no-show rate and chair utilisation % for a period, with the previous period.', 'input_schema' => $schema()],
            ['name' => 'top_services', 'description' => 'The best-selling services in a period, by revenue or by number sold.', 'input_schema' => $schema([
                'by' => ['type' => 'string', 'enum' => ['revenue', 'count']], 'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 10],
            ])],
            ['name' => 'barber_performance', 'description' => 'Each barber in a period: customers served, completed bookings, utilisation %, no-show rate, rating, and revenue (if allowed).', 'input_schema' => $schema()],
            ['name' => 'busiest_hours', 'description' => 'When bookings happen: the busiest and quietest weekday-and-hour slots in a period (max 92 days), in the salon’s local time.', 'input_schema' => $schema()],
            ['name' => 'customer_mix', 'description' => 'New and returning customers in a period, and customers inactive for N days now.', 'input_schema' => $schema([
                'inactive_days' => ['type' => 'integer', 'minimum' => 14, 'maximum' => 365],
            ])],
            ['name' => 'inactive_customers', 'description' => 'How many customers who visited before have not visited in the last N days (default 45).', 'input_schema' => ['type' => 'object', 'properties' => [
                'days' => ['type' => 'integer', 'minimum' => 14, 'maximum' => 365], 'branch' => $period['branch'],
            ], 'additionalProperties' => false]],
            ['name' => 'loyalty_summary', 'description' => 'Loyalty points and punches issued and redeemed in a period (all branches).', 'input_schema' => $schema()],
            ['name' => 'membership_summary', 'description' => 'Active members and monthly recurring revenue (MRR) on the last day of a period (all branches).', 'input_schema' => $schema()],
            ['name' => 'suggest_action', 'description' => 'Attach a link button under your answer, e.g. to create a campaign or open a report. Use it for suggestions instead of writing links.', 'input_schema' => [
                'type' => 'object', 'additionalProperties' => false, 'required' => ['action', 'label'],
                'properties' => ['action' => ['type' => 'string', 'enum' => self::SUGGESTIONS], 'label' => ['type' => 'string', 'description' => 'Short button text in the user’s language, no numbers.']],
            ]],
        ];
    }

    /**
     * Runs one tool. Refusals and bad input come back as `{error, message}` for the model to
     * explain; they never throw.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function run(string $name, array $input): array
    {
        if (! in_array($name, array_column($this->definitions(), 'name'), true)) {
            return ['error' => 'unknown_tool', 'message' => "There is no tool called {$name}."];
        }
        if ($name === 'suggest_action') {
            return $this->suggest((string) ($input['action'] ?? ''), (string) ($input['label'] ?? ''));
        }
        if (! $this->base->canView) {
            return ['error' => 'not_permitted', 'message' => 'This user may not see analytics.'];
        }
        if (in_array($name, self::FINANCIAL, true) && ! $this->base->financial) {
            return ['error' => 'not_permitted', 'message' => 'This user may not see revenue or other money figures. Say so; do not estimate them.'];
        }
        try {
            $view = $this->view($input);
        } catch (InvalidArgumentException $e) {
            return ['error' => 'invalid_input', 'message' => $e->getMessage()];
        }
        $k = $view->query();
        $where = ['range' => $view->range->toArray(), 'branch' => $view->branch === null ? 'all branches you can see' : $this->branchName($view->branch)];
        $this->sources[] = ['metric' => $name, 'from' => $view->range->from, 'to' => $view->range->to, 'branch' => $view->branch?->public_id];

        $data = match ($name) {
            'revenue_by_period' => $this->revenue($k, $view),
            'bookings_summary' => $this->bookings($k, $view),
            'top_services' => $this->services($k, $view, (string) ($input['by'] ?? 'revenue'), (int) ($input['limit'] ?? 5)),
            'barber_performance' => ['barbers' => array_map(fn (array $b) => $this->barberRow($b, $view), $k->barbers())],
            'busiest_hours' => $this->hours($view),
            'customer_mix' => $k->customerMix((int) ($input['inactive_days'] ?? KpiQuery::INACTIVE_DAYS)),
            'inactive_customers' => $this->inactive($k, (int) ($input['days'] ?? KpiQuery::INACTIVE_DAYS)),
            'loyalty_summary' => $k->loyalty() + ['note' => 'Loyalty is counted for the whole salon, not per branch.'],
            'membership_summary' => $this->members($k, $view),
            default => ['error' => 'unknown_tool'], // unreachable: checked against definitions() above
        };

        return ['metric' => $name] + $where + $data + ['data_updated_at' => $k->computedAt()];
    }

    /** @param array<string, mixed> $input */
    private function view(array $input): AnalyticsView
    {
        $tz = $this->base->salon->timezone ?: 'Asia/Qatar';
        $period = (string) ($input['period'] ?? '30d');
        $range = match (true) {
            $period === 'custom' => DateRange::of((string) ($input['from'] ?? ''), (string) ($input['to'] ?? '')),
            $period === 'last_month' => DateRange::of(CarbonImmutable::now($tz)->subMonthNoOverflow()->startOfMonth()->toDateString(), CarbonImmutable::now($tz)->subMonthNoOverflow()->endOfMonth()->toDateString()),
            default => DateRange::preset($period, $tz),
        };
        $branch = isset($input['branch']) ? (string) $input['branch'] : null;
        if ($branch !== null && collect($this->base->branches)->firstWhere('public_id', $branch) === null) {
            throw new InvalidArgumentException('Unknown branch id; use one from the instructions or omit it.');
        }

        return AnalyticsView::forUser($this->base->user, $range, $branch);
    }

    private function money(int $minor): string
    {
        return str_replace(["\u{a0}", "\u{202f}"], ' ', Money::ofMinor($minor, $this->base->salon->currency)->format('en'));
    }

    private function branchName(Branch $b): string
    {
        return (string) ($b->getTranslation('name', 'en', false) ?: $b->getTranslation('name', 'ar', false));
    }

    /** @return array<string, mixed> */
    private function revenue(KpiQuery $k, AnalyticsView $v): array
    {
        $t = $k->totals();
        $prev = $k->totals($v->range->previous());
        $change = $prev['revenue_amount'] > 0 ? round(($t['revenue_amount'] - $prev['revenue_amount']) * 100 / $prev['revenue_amount'], 1) : null;

        return [
            'revenue' => $this->money((int) $t['revenue_amount']), 'refunds' => $this->money((int) $t['refunds_amount']),
            'net_revenue' => $this->money((int) $t['net_revenue_amount']), 'tips' => $this->money((int) $t['tips_amount']),
            'average_sale' => $t['average_sale_amount'] === null ? null : $this->money((int) $t['average_sale_amount']),
            'completed_visits' => (int) $t['bookings_completed'],
            'previous_period' => $v->range->previous()->toArray() + ['revenue' => $this->money((int) $prev['revenue_amount'])],
            'change_pct' => $change,
            'definition' => 'Revenue = completed sales (services, add-ons, products, memberships) after discounts, excluding tips; refunds are counted on the day they were paid back.',
        ];
    }

    /** @return array<string, mixed> */
    private function bookings(KpiQuery $k, AnalyticsView $v): array
    {
        $t = $k->totals();
        $prev = $k->totals($v->range->previous());

        return [
            'by_status' => $k->bookingsByStatus(),
            'no_show_rate_pct' => $t['no_show_rate_pct'], 'utilisation_pct' => $t['utilisation_pct'],
            'booked_hours' => round($t['booked_minutes'] / 60, 1), 'available_hours' => round($t['available_minutes'] / 60, 1),
            'previous_period' => $v->range->previous()->toArray() + ['bookings' => (int) $prev['bookings_total'], 'no_show_rate_pct' => $prev['no_show_rate_pct'], 'utilisation_pct' => $prev['utilisation_pct']],
        ];
    }

    /** @return array<string, mixed> */
    private function services(KpiQuery $k, AnalyticsView $v, string $by, int $limit): array
    {
        $byRevenue = $by !== 'count' && $v->financial;

        return [
            'ranked_by' => $byRevenue ? 'revenue' : 'number sold',
            'note' => $by !== 'count' && ! $v->financial ? 'Ranked by number sold: this user may not see revenue.' : null,
            'services' => array_map(fn (array $s) => array_filter([
                'name' => $s['name']['en'] ?? $s['name']['ar'] ?? null, 'name_ar' => $s['name']['ar'] ?? null, 'sold' => $s['count'],
                'revenue' => $v->financial ? $this->money($s['revenue_amount']) : null,
            ], fn ($x) => $x !== null), $k->topServices($byRevenue ? 'revenue' : 'count', max(1, min(10, $limit)))),
        ];
    }

    /**
     * @param  array<string, mixed>  $b
     * @return array<string, mixed>
     */
    private function barberRow(array $b, AnalyticsView $v): array
    {
        return array_filter([
            'name' => $b['name']['en'] ?? $b['name']['ar'] ?? null, 'name_ar' => $b['name']['ar'] ?? null,
            'customers_served' => $b['customers_served'], 'completed_bookings' => $b['bookings_completed'], 'no_shows' => $b['bookings_no_show'],
            'utilisation_pct' => $b['utilisation_pct'], 'no_show_rate_pct' => $b['no_show_rate_pct'],
            'rating' => $b['rating'], 'reviews' => $b['rating_count'],
            'revenue' => $v->financial ? $this->money($b['revenue_amount']) : null,
            'commission' => $v->financial ? 'not available yet' : null,
        ], fn ($x) => $x !== null);
    }

    /** @return array<string, mixed> */
    private function hours(AnalyticsView $v): array
    {
        $range = $v->range->days() > 92 ? DateRange::of(CarbonImmutable::parse($v->range->to)->subDays(91)->toDateString(), $v->range->to) : $v->range;
        $tz = $v->salon->timezone ?: 'Asia/Qatar';
        $q = DB::table('bookings')->where('salon_id', $v->salon->id)->where('status', '!=', 'cancelled')
            ->where('starts_at', '>=', CarbonImmutable::parse($range->from, $tz)->startOfDay()->utc())
            ->where('starts_at', '<', CarbonImmutable::parse($range->to, $tz)->addDay()->startOfDay()->utc());
        if ($v->branchIds !== null) {
            $q->whereIn('branch_id', $v->branchIds);
        }
        $slots = [];
        foreach ($q->pluck('starts_at') as $at) {
            $local = CarbonImmutable::parse((string) $at, 'UTC')->setTimezone($tz);
            $key = $local->format('l').' '.$local->format('H').':00';
            $slots[$key] = ($slots[$key] ?? 0) + 1;
        }
        arsort($slots);
        $fmt = fn (array $s) => array_map(fn (string $k, int $n) => ['slot' => $k, 'bookings' => $n], array_keys($s), array_values($s));

        return [
            'range_used' => $range->toArray(),
            'total_bookings' => array_sum($slots),
            'busiest' => $fmt(array_slice($slots, 0, 5, true)),
            'quietest' => $fmt(array_slice(array_reverse($slots, true), 0, 3, true)),
            'note' => 'Quietest = slots with the fewest bookings among slots that had any; hours with none are not listed.',
        ];
    }

    /** @return array<string, mixed> */
    private function inactive(KpiQuery $k, int $days): array
    {
        $days = max(14, min(365, $days));

        return ['inactive_customers' => $k->inactiveCount($days), 'inactive_days' => $days, 'definition' => "Customers with a completed visit before, but none in the last {$days} days."];
    }

    /** @return array<string, mixed> */
    private function members(KpiQuery $k, AnalyticsView $v): array
    {
        $m = $k->memberships();

        return ['active_members' => $m['active_members'], 'mrr' => $this->money($m['mrr_amount']), 'as_of' => $m['as_of'], 'note' => 'MRR = active memberships at their monthly price (quarterly ÷ 3, yearly ÷ 12), all branches.'];
    }

    /** @return array<string, mixed> */
    private function suggest(string $action, string $label): array
    {
        $user = $this->base->user;
        $marketing = Feature::enabled($this->base->salon, Feature::MARKETING);
        [$allowed, $url] = match ($action) {
            'create_campaign' => [$marketing && $user->can('campaign.create'), '/marketing'],
            'build_inactive_segment' => [$marketing && $user->can('segment.manage'), '/marketing/segments'],
            'open_offer_codes' => [$marketing && $user->can('offer_code.manage'), '/marketing/offer-codes'],
            'open_reports' => [$user->can('analytics.view'), '/reports'],
            'open_sales_report' => [$user->can('report.sales.view'), '/reports/sales'],
            default => [false, ''],
        };
        $label = trim(mb_substr($label, 0, 60));
        if (! $allowed || $label === '') {
            return ['error' => 'not_available', 'message' => 'That action is not available to this user; do not offer it.'];
        }
        if (count($this->suggestions) < 3 && ! in_array($action, array_column($this->suggestions, 'action'), true)) {
            $this->suggestions[] = ['label' => $label, 'action' => $action, 'url' => $url];
        }

        return ['ok' => true];
    }
}
