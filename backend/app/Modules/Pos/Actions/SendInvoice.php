<?php

namespace App\Modules\Pos\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Pos\Mail\InvoiceMail;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Support\InvoiceRenderer;
use Illuminate\Support\Facades\Mail;

/**
 * Sends an invoice as a signed, expiring link: by email (queued mail), or as a WhatsApp link the
 * cashier opens (wa.me — sending through the WhatsApp provider arrives with Phase 11).
 */
final class SendInvoice
{
    /**
     * @param  'email'|'whatsapp'  $channel
     * @return array{channel: string, url: string, whatsapp_url?: string}
     */
    public function __invoke(Invoice $invoice, User $actor, string $channel, ?string $to): array
    {
        $url = InvoiceRenderer::publicUrl($invoice);
        if ($channel === 'email') {
            if ($to === null || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
                throw new AppException(ErrorCode::ValidationFailed, errors: ['to' => [__('validation.email', ['attribute' => 'email'])]]);
            }
            Mail::to($to)->queue(InvoiceMail::for($invoice, $url));
            AuditLogger::record('invoice.sent', $invoice, [], ['channel' => 'email'], actor: $actor);

            return ['channel' => 'email', 'url' => $url];
        }

        $phone = preg_replace('/\D/', '', (string) ($to ?? ($invoice->customer_snapshot['phone'] ?? '')));
        $name = (array) ($invoice->seller_snapshot['name'] ?? []);
        $text = ($name['ar'] ?? '').' — '.$invoice->number."\n".$url;
        AuditLogger::record('invoice.sent', $invoice, [], ['channel' => 'whatsapp'], actor: $actor);

        return ['channel' => 'whatsapp', 'url' => $url, 'whatsapp_url' => 'https://wa.me/'.($phone !== '' ? $phone : '').'?text='.rawurlencode($text)];
    }
}
