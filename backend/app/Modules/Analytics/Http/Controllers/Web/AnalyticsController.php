<?php

namespace App\Modules\Analytics\Http\Controllers\Web;

use App\Core\Identity\Models\User;
use App\Modules\Analytics\Support\AnalyticsView;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The dashboard home (KPI tiles and charts), the reports page (the full barber and service tables)
 * and the CSV export — all from `metrics_daily` (ADR-017), within the user's analytics permissions.
 */
final class AnalyticsController
{
    public function dashboard(Request $request): Response
    {
        $view = AnalyticsView::from($request, $this->user($request));

        return Inertia::render('Dashboard', ['analytics' => $view->dashboard(), 'filters' => $view->filters()]);
    }

    public function reports(Request $request): Response
    {
        $view = AnalyticsView::from($request, $this->user($request));
        abort_unless($view->canView, 403);
        $k = $view->query();
        $services = array_map(fn (array $s) => $view->financial ? $s + ['revenue' => $view->money($s['revenue_amount'])] : array_diff_key($s, ['revenue_amount' => 1]),
            $k->topServices($view->financial ? 'revenue' : 'count', 20));

        return Inertia::render('Reports/Index', [
            'analytics' => $view->dashboard(),
            'services' => $services,
            'filters' => $view->filters(),
        ]);
    }

    /** One row per day of the range; money columns only with `analytics.financial`. */
    public function export(Request $request): StreamedResponse
    {
        $view = AnalyticsView::from($request, $this->user($request));
        abort_unless($view->export, 403);
        $metrics = ['bookings_total', 'bookings_completed', 'bookings_cancelled', 'bookings_no_show', 'booked_minutes', 'available_minutes', 'customers_served', 'new_customers', 'returning_customers'];
        $money = $view->financial ? ['revenue_amount', 'refunds_amount', 'tips_amount'] : [];
        $series = $view->query()->series([...$money, ...$metrics]);
        $currency = $view->salon->currency;
        $name = "analytics-{$view->range->from}-{$view->range->to}.csv";

        return response()->streamDownload(function () use ($series, $money, $metrics, $currency) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}"); // so spreadsheet apps read UTF-8
            fputcsv($out, ['date', ...array_map(fn (string $m) => str_replace('_amount', "_{$currency}", $m), $money), ...$metrics, 'utilisation_pct']);
            foreach ($series as $p) {
                $row = [$p['date']];
                foreach ($money as $m) {
                    $row[] = number_format(((int) $p[$m]) / 100, 2, '.', '');
                }
                foreach ($metrics as $m) {
                    $row[] = $p[$m];
                }
                $row[] = $p['available_minutes'] > 0 ? round($p['booked_minutes'] * 100 / $p['available_minutes'], 1) : '';
                fputcsv($out, $row);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
