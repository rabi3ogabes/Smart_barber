<?php

namespace App\Modules\Notification\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A notification by email, right-to-left in Arabic. Sent from the (already queued) send job. */
final class NotificationMail extends Mailable
{
    public function __construct(public readonly string $heading, public readonly string $text, public readonly ?string $link, public readonly string $lang) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.notification', with: [
            'heading' => $this->heading,
            'text' => $this->text,
            'link' => $this->link !== null && str_starts_with($this->link, 'http') ? $this->link : null,
            'dir' => $this->lang === 'ar' ? 'rtl' : 'ltr',
            'lang' => $this->lang,
        ]);
    }
}
