<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Support\InvoiceRenderer;
use Illuminate\Http\Response;

/**
 * `/i/{invoice}` — the invoice behind a signed, expiring link (email, WhatsApp, QR, customer app).
 * The `signed` middleware rejects tampered or expired links before this runs.
 */
final class PublicInvoiceController
{
    public function show(string $invoice, InvoiceRenderer $renderer): Response
    {
        return response($renderer->html($this->find($invoice)));
    }

    public function receipt(string $invoice, InvoiceRenderer $renderer): Response
    {
        return response($renderer->html($this->find($invoice), 'receipt'));
    }

    public function pdf(string $invoice, InvoiceRenderer $renderer): Response
    {
        $model = $this->find($invoice);

        return response($renderer->pdf($model), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$model->number.'.pdf"']);
    }

    private function find(string $publicId): Invoice
    {
        $invoice = Tenancy::bypass(fn () => Invoice::query()->where('public_id', $publicId)->first());
        abort_if($invoice === null, 404);
        Tenancy::set(Salon::query()->findOrFail($invoice->salon_id));

        return $invoice;
    }
}
