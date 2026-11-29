<?php

namespace App\Modules\Billing\Support;

use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\PlatformInvoice;
use Mpdf\Mpdf;

/**
 * Bilingual PDF of a platform invoice (same layout family as the salon's own invoices).
 */
final class InvoiceDocument
{
    public function pdf(PlatformInvoice $invoice): string
    {
        $salon = Salon::query()->withTrashed()->findOrFail($invoice->salon_id);
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $fonts = resource_path('fonts');
        $mpdf = new Mpdf([
            'tempDir' => storage_path('framework/cache/mpdf'), 'fontDir' => [$fonts],
            'fontdata' => ['plex' => ['R' => 'IBMPlexSansArabic-Regular.ttf', 'B' => 'IBMPlexSansArabic-SemiBold.ttf', 'useOTL' => 0xFF, 'useKashida' => 75]],
            'default_font' => 'plex', 'format' => 'A4', 'margin_left' => 15, 'margin_right' => 15, 'margin_top' => 15, 'margin_bottom' => 15, 'autoLangToFont' => false,
        ]);
        $mpdf->SetTitle($invoice->number);
        $date = fn ($t) => $t?->setTimezone($tz)->format('Y-m-d');
        $mpdf->WriteHTML(view('billing.invoice', [
            'i' => BillingPresenter::invoice($invoice), 'number' => $invoice->number, 'salon' => $salon->getTranslations('name'), 'legal' => $salon->legal_name,
            'issued' => $date($invoice->issued_at), 'due' => $date($invoice->due_at), 'from' => $date($invoice->period_start), 'to' => $date($invoice->period_end),
            'en' => fn (string $k) => (string) __("billing.pdf.{$k}", [], 'en'), 'ar' => fn (string $k) => (string) __("billing.pdf.{$k}", [], 'ar'),
            'support' => (string) PlatformSettings::get('platform.support_email'),
        ])->render());

        return $mpdf->Output('', 'S');
    }
}
