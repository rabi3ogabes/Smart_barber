<?php

namespace App\Modules\Commission\Support;

use App\Core\Tenancy\Models\Salon;
use App\Modules\Commission\Models\CommissionStatement;
use Carbon\CarbonImmutable;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Statement PDF (bilingual, like the invoices) and the payroll CSV (ADR-018).
 */
final class StatementDocuments
{
    public function pdf(CommissionStatement $s): string
    {
        $salon = Salon::query()->findOrFail($s->salon_id);
        $data = CommissionPresenter::statement($s->loadMissing('barber'), true);
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $data['lines'] = array_map(fn (array $l) => $l + [
            'date' => CarbonImmutable::parse($l['at'])->setTimezone($tz)->format('Y-m-d'),
            'item_en' => (string) ($l['item']['en'] ?? $l['item']['ar'] ?? ''), 'item_ar' => (string) ($l['item']['ar'] ?? ''),
        ], $data['lines']);

        $fonts = resource_path('fonts');
        $mpdf = new Mpdf([
            'tempDir' => storage_path('framework/cache/mpdf'), 'fontDir' => [$fonts],
            'fontdata' => ['plex' => ['R' => 'IBMPlexSansArabic-Regular.ttf', 'B' => 'IBMPlexSansArabic-SemiBold.ttf', 'useOTL' => 0xFF, 'useKashida' => 75]],
            'default_font' => 'plex', 'format' => 'A4', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 15, 'margin_bottom' => 15, 'autoLangToFont' => false,
        ]);
        $mpdf->SetTitle('Commission statement');
        $mpdf->WriteHTML(view('commissions.statement', [
            's' => $data, 'title' => 'Commission statement', 'locked' => $s->isLocked(),
            'salon' => $salon->getTranslations('name'), 'barber' => $s->barber?->getTranslations('display_name') ?? [],
            'approved' => $s->approved_at?->setTimezone($tz)->format('Y-m-d H:i'),
            'kinds' => ['service' => 'Service · خدمة', 'product' => 'Product · منتج', 'tip' => 'Tip · إكرامية'],
        ])->render());

        return $mpdf->Output('', 'S');
    }

    /**
     * One row per statement whose period starts in [$from, $to]: amounts in major units, ready for
     * payroll. By default approved statements only.
     */
    public function payrollCsv(string $from, string $to, bool $approvedOnly): StreamedResponse
    {
        $rows = CommissionStatement::query()->with('barber.user')->whereBetween('period_start', [$from, $to])
            ->when($approvedOnly, fn ($q) => $q->where('status', CommissionStatement::APPROVED))->orderBy('period_start')->orderBy('barber_id')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ['barber_id', 'barber_name_en', 'barber_name_ar', 'email', 'period_start', 'period_end', 'status', 'currency', 'services', 'products', 'tips', 'deductions', 'total', 'approved_at']);
            $major = fn (int $v) => number_format($v / 100, 2, '.', '');
            foreach ($rows as $s) {
                fputcsv($out, [
                    $s->barber?->public_id, $s->barber?->getTranslation('display_name', 'en', false), $s->barber?->getTranslation('display_name', 'ar', false), $s->barber?->user?->email,
                    $s->period_start->format('Y-m-d'), $s->period_end->format('Y-m-d'), $s->status, $s->currency,
                    $major($s->services_amount), $major($s->products_amount), $major($s->tips_amount), $major($s->deductions_amount), $major($s->total_amount),
                    $s->approved_at?->toIso8601ZuluString(),
                ]);
            }
            fclose($out);
        }, "payroll-commissions-{$from}-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
