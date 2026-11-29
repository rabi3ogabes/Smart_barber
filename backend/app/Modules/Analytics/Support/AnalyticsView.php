<?php

namespace App\Modules\Analytics\Support;

use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Features\Feature;
use App\Core\Identity\Models\User;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Staff\Models\Barber;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * What one user may see of the analytics, and the filters they asked for (ADR-017):
 * - `analytics.view` scope: the whole salon, their branches, or (barbers) only their own numbers;
 * - `analytics.financial`: money (revenue, refunds, tips, MRR, average sale) — without it those
 *   keys are absent, not zero;
 * - `analytics.export`: the CSV.
 *
 * Filters: `range` preset (today, 7d, 30d, month, year) or `from`/`to`, and `branch`.
 */
final class AnalyticsView
{
    /**
     * @param  list<int>|null  $branchIds
     * @param  list<Branch>  $branches
     */
    private function __construct(
        public readonly Salon $salon,
        public readonly User $user,
        public readonly bool $canView,
        public readonly bool $financial,
        public readonly bool $export,
        public readonly string $scope,
        public readonly ?int $barberId,
        public readonly ?array $branchIds,
        public readonly array $branches,
        public readonly ?Branch $branch,
        public readonly DateRange $range,
        public readonly string $preset,
    ) {}

    public static function from(Request $request, User $user): self
    {
        $salon = Tenancy::current() ?? abort(404);
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $f = $request->validate([
            'range' => ['nullable', 'in:'.implode(',', [...DateRange::PRESETS, 'custom'])],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'],
            'branch' => ['nullable', 'string', 'size:26'],
        ]);
        $preset = $f['range'] ?? (isset($f['from'], $f['to']) ? 'custom' : '30d');
        try {
            $range = $preset === 'custom' && isset($f['from'], $f['to']) ? DateRange::of($f['from'], $f['to']) : DateRange::preset($preset === 'custom' ? '30d' : $preset, $tz);
        } catch (InvalidArgumentException) {
            $range = DateRange::preset('30d', $tz);
        }

        return self::forUser($user, $range, $f['branch'] ?? null, $preset === 'custom' && isset($f['from']) ? 'custom' : $preset);
    }

    /**
     * The same rules for any caller with a signed-in member in the current tenancy (the dashboard,
     * the export, the assistant's tools). An unknown or out-of-scope branch is ignored.
     */
    public static function forUser(User $user, DateRange $range, ?string $branchPublicId = null, string $preset = 'custom'): self
    {
        $salon = Tenancy::current() ?? throw new \LogicException('No tenant.');
        $scope = Access::scope($user, 'analytics.view');
        $allowed = Access::branchIds($user, Tenancy::membership(), 'analytics.view');
        $branches = Access::visibleBranches($user)->filter(fn (Branch $b) => $allowed === null || in_array($b->id, $allowed, true))->values()->all();
        $branch = $branchPublicId !== null ? collect($branches)->firstWhere('public_id', $branchPublicId) : null;
        $branchIds = $branch !== null ? [$branch->id] : $allowed;
        $barberId = $scope === P::SCOPE_OWN ? Barber::query()->where('user_id', $user->id)->value('id') : null;
        $canView = $scope !== null && ($scope !== P::SCOPE_OWN || $barberId !== null);

        return new self(
            $salon, $user, $canView,
            $canView && $scope !== P::SCOPE_OWN && Access::scope($user, 'analytics.financial') !== null,
            $canView && Access::scope($user, 'analytics.export') !== null,
            $scope ?? 'none', $barberId, $branchIds, $branches, $branch, $range, $preset,
        );
    }

    /** The same user and branch over another range. */
    public function withRange(DateRange $range): self
    {
        return new self($this->salon, $this->user, $this->canView, $this->financial, $this->export, $this->scope, $this->barberId, $this->branchIds, $this->branches, $this->branch, $range, 'custom');
    }

    public function query(?DateRange $range = null): KpiQuery
    {
        return new KpiQuery($this->salon, $range ?? $this->range, $this->branchIds, $this->barberId);
    }

    /** @return array{amount: int, currency: string, formatted: string}|null */
    public function money(?int $minor): ?array
    {
        return $minor === null ? null : Money::ofMinor($minor, $this->salon->currency)->toArray();
    }

    /**
     * The dashboard home: KPI tiles and up to four charts.
     *
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        if (! $this->canView) {
            return ['can' => ['view' => false]];
        }
        $k = $this->query();
        $cmp = $k->compare(['revenue_amount', 'net_revenue_amount', 'bookings_total', 'bookings_completed', 'utilisation_pct', 'no_show_rate_pct', 'new_customers']);
        $mix = $k->customerMix();
        $tiles = [
            'bookings' => $cmp['bookings_total'] + ['completed' => $cmp['bookings_completed']['current']],
            'utilisation' => $cmp['utilisation_pct'],
            'no_show_rate' => $cmp['no_show_rate_pct'],
            'customers' => $mix + ['new_change_pct' => $cmp['new_customers']['change_pct']],
        ];
        if ($this->financial) {
            $t = $k->totals();
            $tiles['revenue'] = [
                'current' => $this->money($cmp['revenue_amount']['current']), 'previous' => $this->money($cmp['revenue_amount']['previous']),
                'change_pct' => $cmp['revenue_amount']['change_pct'], 'net' => $this->money($t['net_revenue_amount']), 'refunds' => $this->money($t['refunds_amount']),
                'tips' => $this->money($t['tips_amount']), 'average_sale' => $this->money($t['average_sale_amount']),
            ];
            $m = $k->memberships();
            $tiles['memberships'] = ['active_members' => $m['active_members'], 'mrr' => $this->money($m['mrr_amount']), 'as_of' => $m['as_of']];
        }
        if ($this->barberId === null) {
            $tiles['loyalty'] = $k->loyalty();
        }

        $series = $k->series(['revenue_amount', 'bookings_total', 'bookings_completed']);
        if (! $this->financial) {
            $series = array_map(fn (array $p) => array_diff_key($p, ['revenue_amount' => 1]), $series);
        }

        return [
            'can' => ['view' => true, 'financial' => $this->financial, 'export' => $this->export, 'assistant' => Feature::enabled($this->salon, Feature::ASSISTANT) && $this->user->can('assistant.use')],
            'scope' => $this->barberId !== null ? 'own' : ($this->branchIds === null ? 'salon' : 'branches'),
            'tiles' => $tiles,
            'charts' => [
                'series' => $series,
                'statuses' => $k->bookingsByStatus(),
                'top_services' => array_map(fn (array $s) => $this->financial ? $s + ['revenue' => $this->money($s['revenue_amount'])] : array_diff_key($s, ['revenue_amount' => 1]),
                    $k->topServices($this->financial ? 'revenue' : 'count', 5)),
                'barbers' => $this->barbers($k),
            ],
            'computed_at' => $k->computedAt(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function barbers(KpiQuery $k): array
    {
        return array_map(function (array $b) {
            $row = $b;
            unset($row['revenue_amount'], $row['tips_amount'], $row['commission_amount']);
            if ($this->financial) {
                $row['revenue'] = $this->money($b['revenue_amount']);
                $row['tips'] = $this->money($b['tips_amount']);
                $row['commission'] = null; // the commission module isn't built yet
            }

            return $row;
        }, $k->barbers());
    }

    /** @return array<string, mixed> */
    public function filters(): array
    {
        return [
            'range' => $this->preset, 'from' => $this->range->from, 'to' => $this->range->to,
            'previous' => $this->range->previous()->toArray(), 'branch' => $this->branch?->public_id,
            'branches' => array_map(fn (Branch $b) => ['id' => $b->public_id, 'name' => $b->getTranslations('name')], $this->branches),
            'all_branches_allowed' => Access::scope($this->user, 'analytics.view') === P::SCOPE_ALL,
        ];
    }
}
