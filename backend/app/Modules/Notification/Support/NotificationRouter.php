<?php

namespace App\Modules\Notification\Support;

use App\Core\Contracts\PlanLimits;
use App\Core\Features\Feature;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Customer\Actions\AnonymiseCustomer;
use App\Modules\Notification\Models\NotificationTemplate;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Models\WhatsAppContact;
use App\Modules\Notification\Models\WhatsAppTemplate;

/**
 * Decides, per channel, whether a message may go out — and if not, the reason that is logged
 * (ADR-016). In order: the salon's channels for the event, the customer's app preferences, the
 * consent ledger (WhatsApp and SMS need an opt-in; marketing needs a marketing opt-in; "STOP"
 * opts out), a way to reach them, and for WhatsApp an approved template or an open 24-hour window.
 */
final class NotificationRouter
{
    /**
     * Channels the salon uses for an event (setting `notifications.channels`), default from the catalog.
     *
     * @return list<string>
     */
    public static function channelsFor(Salon $salon, string $event): array
    {
        $configured = (array) Settings::get($salon, 'notifications.channels', []);
        $channels = isset($configured[$event]) && is_array($configured[$event]) ? $configured[$event] : (NotificationCatalog::get($event)['channels'] ?? []);

        return array_values(array_intersect(NotificationCatalog::CHANNELS, $channels));
    }

    /**
     * @param  array<string, mixed>  $vars
     * @return array{reason: string|null, whatsapp_template: string|null}
     */
    public static function decide(Salon $salon, Recipient $to, string $event, string $channel, array $vars): array
    {
        $def = NotificationCatalog::get($event);
        $marketing = NotificationCatalog::isMarketing($event);
        $no = fn (string $reason) => ['reason' => $reason, 'whatsapp_template' => null];

        if ($to->audience === NotificationCatalog::CUSTOMER) {
            if ($to->customer !== null && ($to->customer->trashed() || $to->customer->name === AnonymiseCustomer::DELETED_NAME)) {
                return $no('anonymised');
            }
            $category = $def['category'] ?? 'booking_updates';
            if ($to->account !== null && ! ($to->account->notificationPreferences()[$category] ?? true)) {
                return $no('preference_off');
            }
            if ($marketing && $to->account === null && in_array($channel, ['in_app', 'push'], true)) {
                return $no('no_app');
            }
        }

        switch ($channel) {
            case 'in_app':
                return $to->account === null && $to->user === null ? $no('no_app') : ['reason' => null, 'whatsapp_template' => null];
            case 'push':
                return $to->pushTokens === [] ? $no('no_device') : ['reason' => null, 'whatsapp_template' => null];
            case 'email':
                if ($to->email === null || $to->email === '') {
                    return $no('no_address');
                }
                if ($marketing && ! ConsentLedger::allowsMarketing($to->customer->id ?? 0, 'email')) {
                    return $no('no_consent');
                }

                return ['reason' => null, 'whatsapp_template' => null];
            case 'sms':
                if ($to->phone === null || $to->customer === null) {
                    return $no('no_address');
                }
                $ok = $marketing ? ConsentLedger::allowsMarketing($to->customer->id, 'sms') : ConsentLedger::allows($to->customer->id, 'sms');

                return $ok ? ['reason' => null, 'whatsapp_template' => null] : $no($marketing ? 'no_consent' : 'opted_out');
            case 'whatsapp':
                return self::whatsapp($salon, $to, $event, $marketing, $vars);
        }

        return $no('unknown_channel');
    }

    /**
     * @param  array<string, mixed>  $vars
     * @return array{reason: string|null, whatsapp_template: string|null}
     */
    private static function whatsapp(Salon $salon, Recipient $to, string $event, bool $marketing, array $vars): array
    {
        $no = fn (string $reason) => ['reason' => $reason, 'whatsapp_template' => null];
        if ($to->customer === null || $to->phone === null) {
            return $no('no_address');
        }
        if (! Feature::enabled($salon, Feature::WHATSAPP)) {
            return $no('feature_off');
        }
        if (! app(PlanLimits::class)->allows((int) $salon->id, PlanLimits::WHATSAPP)) {
            return $no('plan_limit'); // the month's WhatsApp allowance is used up (ADR-019)
        }
        $account = WhatsAppAccount::query()->where('status', 'active')->first();
        if ($account === null) {
            return $no('not_configured');
        }
        $id = $to->customer->id;
        if (ConsentLedger::latest($id, 'whatsapp', 'all') === false) {
            return $no('opted_out'); // "STOP"
        }
        if ($marketing ? ! ConsentLedger::allowsMarketing($id, 'whatsapp') : ConsentLedger::latest($id, 'whatsapp', 'all') !== true) {
            return $no('no_consent');
        }
        $name = is_string($vars['whatsapp_template'] ?? null) ? $vars['whatsapp_template']
            : NotificationTemplate::query()->where('event_key', $event)->where('channel', 'whatsapp')->where('locale', $to->locale)->where('is_active', true)->value('whatsapp_template');
        $approved = $name !== null && WhatsAppTemplate::query()->where('whatsapp_account_id', $account->id)->where('name', $name)
            ->where('language', $to->locale)->where('status', 'approved')->exists();
        if ($approved) {
            return ['reason' => null, 'whatsapp_template' => (string) $name];
        }
        // No approved template: free-form text only while the customer's 24-hour window is open,
        // and never for marketing.
        $contact = WhatsAppContact::query()->where('customer_id', $id)->first();

        return ! $marketing && $contact !== null && $contact->windowOpen() ? ['reason' => null, 'whatsapp_template' => null] : $no('outside_24h_window');
    }
}
