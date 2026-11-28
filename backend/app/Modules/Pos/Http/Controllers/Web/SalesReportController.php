<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Support\SalesReport;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daily sales report (report.sales.view): sales, by payment method, by barber, refunds. A barber
 * (scope "own") sees only their own row.
 */
final class SalesReportController
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $f = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'branch' => ['nullable', 'string', 'size:26']]);
        $salon = Tenancy::current() ?? abort(404);
        $tz = $salon->timezone ?? 'Asia/Qatar';
        $from = CarbonImmutable::parse($f['from'] ?? now($tz)->toDateString(), $tz)->startOfDay();
        $to = CarbonImmutable::parse($f['to'] ?? $from->toDateString(), $tz)->endOfDay();
        $allowed = Access::branchIds($user, Tenancy::membership(), 'report.sales.view');
        $branches = Access::visibleBranches($user)->filter(fn (Branch $b) => $allowed === null || in_array($b->id, $allowed, true))->values();
        $branch = isset($f['branch']) ? $branches->firstWhere('public_id', $f['branch']) : null;
        $branchIds = $branch !== null ? [$branch->id] : $allowed;

        $report = SalesReport::build($from->utc(), $to->utc(), $branchIds, $salon->currency);
        if (Access::scope($user, 'report.sales.view') === 'own') {
            $mine = Barber::query()->where('user_id', $user->id)->value('public_id');
            $report = ['by_barber' => array_values(array_filter($report['by_barber'], fn (array $r) => $r['barber']['id'] === $mine))];
        }

        return Inertia::render('Reports/Sales', [
            'report' => $report,
            'filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'branch' => $branch?->public_id],
            'branches' => $branches->map(fn (Branch $b) => ['id' => $b->public_id, 'name' => $b->getTranslations('name')])->values(),
            'ownOnly' => Access::scope($user, 'report.sales.view') === 'own',
        ]);
    }
}
