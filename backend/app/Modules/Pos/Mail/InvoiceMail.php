<?php

namespace App\Modules\Pos\Mail;

use App\Modules\Pos\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** "Your invoice" with a signed link (queued: rule 9). */
final class InvoiceMail extends Mailable implements ShouldQueue
{
    use Queueable;

    /** Retried with backoff (Phase 15 audit, REL-02): one transient failure must not lose this. */
    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    /**
     * @param  array<string, string>  $salonName
     */
    public function __construct(public readonly string $number, public readonly array $salonName, public readonly string $url, public readonly string $total)
    {
        $this->onQueue('notifications');
    }

    public static function for(Invoice $invoice, string $url): self
    {
        return new self($invoice->number, (array) ($invoice->seller_snapshot['name'] ?? []), $url, $invoice->money($invoice->total_amount)->format('en'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->salonName['en'] ?? '').' — '.$this->number);
    }

    public function content(): Content
    {
        return new Content(view: 'invoices.mail');
    }
}
