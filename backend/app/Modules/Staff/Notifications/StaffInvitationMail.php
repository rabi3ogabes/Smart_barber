<?php

namespace App\Modules\Staff\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invitation e-mail, queued (rule 9). Bilingual: Arabic first, then English.
 */
final class StaffInvitationMail extends Notification implements ShouldQueue
{
    use Queueable;

    /** Retried with backoff (Phase 15 audit, REL-02): one transient failure must not lose this. */
    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public readonly string $salonNameAr, public readonly string $salonNameEn, public readonly string $url)
    {
        $this->onQueue('notifications');
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('invitations.mail_subject', ['salon' => $this->salonNameEn], 'en').' · '.__('invitations.mail_subject', ['salon' => $this->salonNameAr], 'ar'))
            ->line(__('invitations.mail_body', ['salon' => $this->salonNameAr], 'ar'))
            ->line(__('invitations.mail_body', ['salon' => $this->salonNameEn], 'en'))
            ->action(__('invitations.mail_action', [], 'ar').' / '.__('invitations.mail_action', [], 'en'), $this->url)
            ->line(__('invitations.mail_expiry', [], 'ar'))
            ->line(__('invitations.mail_expiry', [], 'en'));
    }
}
