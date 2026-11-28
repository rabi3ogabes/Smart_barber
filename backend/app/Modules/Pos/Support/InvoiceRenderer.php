<?php

namespace App\Modules\Pos\Support;

use App\Core\Money\Money;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Models\Invoice;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\URL;
use Mpdf\Mpdf;

/**
 * Renders an invoice or credit note from its snapshots only (never from live catalog data):
 * bilingual (Arabic and English labels together), as A4 or an 80 mm thermal receipt, in HTML or PDF.
 * VAT lines appear only when tax was charged (spec-review item 4). The QR is the e-invoicing
 * placeholder: today it encodes the signed public link.
 */
final class InvoiceRenderer
{
    public const LINK_DAYS = 30;

    public static function publicUrl(Invoice $invoice, string $variant = 'show'): string
    {
        $name = match ($variant) {
            'pdf' => 'invoices.public.pdf',
            'receipt' => 'invoices.public.receipt',
            default => 'invoices.public',
        };

        return URL::temporarySignedRoute($name, now()->addDays(self::LINK_DAYS), ['invoice' => $invoice->public_id]);
    }

    /**
     * @return array<string, mixed>
     */
    public function data(Invoice $invoice): array
    {
        $seller = $invoice->seller_snapshot;
        $money = fn (int $minor) => Money::ofMinor($minor, $invoice->currency)->format('en');
        $payments = Tenancy::bypass(fn () => Payment::query()->where('payable_type', 'pos_order')->where('payable_id', $invoice->pos_order_id)
            ->where('status', PaymentStatus::Succeeded->value)->orderBy('id')->get());
        $methods = Tenancy::bypass(fn () => PaymentMethod::query()->whereIn('id', $payments->pluck('payment_method_id'))->get()->keyBy('id'));
        $credit = $invoice->kind === Invoice::CREDIT_NOTE;
        $tz = (string) ($seller['timezone'] ?? 'UTC');

        // Bilingual labels: English · Arabic. Documents are always bilingual (Phase 6).
        $L = [
            'invoice' => ['Tax invoice', 'فاتورة ضريبية'],
            'simple' => ['Invoice', 'فاتورة'],
            'credit' => ['Credit note', 'إشعار دائن'],
            'number' => ['No.', 'رقم'],
            'date' => ['Date', 'التاريخ'],
            'customer' => ['Customer', 'العميل'],
            'tax_no' => ['VAT no.', 'الرقم الضريبي'],
            'item' => ['Item', 'البند'],
            'qty' => ['Qty', 'الكمية'],
            'price' => ['Price', 'السعر'],
            'amount' => ['Amount', 'المبلغ'],
            'subtotal' => ['Subtotal', 'المجموع'],
            'discount' => ['Discount', 'الخصم'],
            'vat' => ['VAT', 'ضريبة القيمة المضافة'],
            'vat_incl' => ['incl.', 'شاملة'],
            'tip' => ['Tip', 'إكرامية'],
            'total' => ['Total', 'الإجمالي'],
            'paid' => ['Paid', 'المدفوع'],
            'tendered' => ['Received', 'المستلم'],
            'change' => ['Change', 'الباقي'],
            'of' => ['For invoice', 'عن الفاتورة'],
            'reason' => ['Reason', 'السبب'],
            'barber' => ['Barber', 'الحلاق'],
            'thanks' => ['Thank you for your visit', 'شكرًا لزيارتكم'],
            'qr' => ['Scan to view this document', 'امسح لعرض المستند'],
        ];
        $l = fn (string $k) => e($L[$k][0]).' · <span class="ar">'.e($L[$k][1]).'</span>';
        $tr = fn ($t, string $lang) => is_array($t) ? (string) ($t[$lang] ?? ($t['en'] ?? ($t['ar'] ?? ''))) : (string) $t;

        return [
            'l' => $l,
            'tr' => $tr,
            'title' => $credit ? 'credit' : (! empty($seller['tax_number']) ? 'invoice' : 'simple'),
            'invoice' => $invoice,
            'credit' => $credit,
            'seller' => $seller,
            'customer' => $invoice->customer_snapshot,
            'issued' => $invoice->issued_at->copy()->setTimezone($tz)->format('Y-m-d H:i'),
            'lines' => array_map(fn (array $l) => $l + [
                'unit_fmt' => $money((int) $l['unit_price']),
                'total_fmt' => $money((int) $l['total']),
                'discount_fmt' => (int) $l['discount'] !== 0 ? $money((int) $l['discount']) : null,
            ], $invoice->lines_snapshot),
            'totals' => [
                'subtotal' => $money($invoice->subtotal_amount),
                'discount' => $invoice->discount_amount !== 0 ? $money($invoice->discount_amount) : null,
                'tax' => $invoice->tax_amount !== 0 || ($seller['tax_rate_bp'] ?? 0) > 0 ? $money($invoice->tax_amount) : null,
                'tip' => $invoice->tip_amount !== 0 ? $money($invoice->tip_amount) : null,
                'total' => $money($invoice->total_amount),
            ],
            'tax_rate' => rtrim(rtrim(number_format(((int) ($seller['tax_rate_bp'] ?? 0)) / 100, 2, '.', ''), '0'), '.'),
            'includes_tax' => (bool) ($seller['prices_include_tax'] ?? true),
            'payments' => $credit ? [] : $payments->filter(fn (Payment $p) => $p->amount > 0)->map(fn (Payment $p) => [
                'method' => $methods->get($p->payment_method_id)?->getTranslations('name') ?? [],
                'amount' => $money($p->amount),
                'tendered' => $p->tendered_amount !== null && $p->change_amount ? $money($p->tendered_amount) : null,
                'change' => $p->change_amount ? $money($p->change_amount) : null,
            ])->values()->all(),
            'original' => $credit ? $invoice->creditNoteOf?->number : null,
            'reason' => $invoice->e_invoice_payload['reason'] ?? null,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode((new Writer(new ImageRenderer(new RendererStyle(140, 1), new SvgImageBackEnd)))->writeString(self::publicUrl($invoice))),
        ];
    }

    public function html(Invoice $invoice, string $layout = 'a4'): string
    {
        return view($layout === 'receipt' ? 'invoices.receipt' : 'invoices.a4', $this->data($invoice) + ['pdf' => false])->render();
    }

    public function pdf(Invoice $invoice, string $layout = 'a4'): string
    {
        $fonts = resource_path('fonts');
        $mpdf = new Mpdf([
            'tempDir' => storage_path('framework/cache/mpdf'),
            'fontDir' => [$fonts],
            'fontdata' => ['plex' => ['R' => 'IBMPlexSansArabic-Regular.ttf', 'B' => 'IBMPlexSansArabic-SemiBold.ttf', 'useOTL' => 0xFF, 'useKashida' => 75]],
            'default_font' => 'plex',
            'format' => $layout === 'receipt' ? [80, 297] : 'A4',
            'margin_left' => $layout === 'receipt' ? 4 : 15,
            'margin_right' => $layout === 'receipt' ? 4 : 15,
            'margin_top' => $layout === 'receipt' ? 4 : 15,
            'margin_bottom' => $layout === 'receipt' ? 4 : 15,
            'autoLangToFont' => false,
        ]);
        $mpdf->SetTitle($invoice->number);
        $mpdf->WriteHTML(view($layout === 'receipt' ? 'invoices.receipt' : 'invoices.a4', $this->data($invoice) + ['pdf' => true])->render());

        return $mpdf->Output('', 'S');
    }
}
