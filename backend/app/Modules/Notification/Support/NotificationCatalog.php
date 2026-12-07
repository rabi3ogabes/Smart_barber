<?php

namespace App\Modules\Notification\Support;

/**
 * Every event the platform can notify about (ADR-016): who receives it, which preference
 * category it falls under, the channels a salon gets by default, and whether it is marketing
 * (which needs the customer's explicit opt-in on WhatsApp and SMS). Salons may switch channels
 * per event (setting `notifications.channels`), never add marketing to transactional events.
 */
final class NotificationCatalog
{
    public const CHANNELS = ['in_app', 'push', 'email', 'whatsapp', 'sms'];

    /** Customer app preference keys (CustomerAccount::NOTIFICATION_DEFAULTS). */
    public const CUSTOMER = 'customer';

    public const STAFF = 'staff';

    /**
     * @var array<string, array{audience: string, category: string, channels: list<string>, marketing?: bool, link?: string}>
     */
    public const EVENTS = [
        'booking.confirmed' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'push', 'whatsapp'], 'link' => 'smartbarber://booking/{{booking}}'],
        'booking.rescheduled' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'push', 'whatsapp'], 'link' => 'smartbarber://booking/{{booking}}'],
        'booking.cancelled' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'push', 'whatsapp'], 'link' => 'smartbarber://booking/{{booking}}'],
        'booking.reminder_24h' => ['audience' => self::CUSTOMER, 'category' => 'reminders', 'channels' => ['in_app', 'push', 'whatsapp'], 'link' => 'smartbarber://booking/{{booking}}'],
        'booking.reminder_2h' => ['audience' => self::CUSTOMER, 'category' => 'reminders', 'channels' => ['push'], 'link' => 'smartbarber://booking/{{booking}}'],
        'queue.you_are_next' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'push'], 'link' => 'smartbarber://queue'],
        'queue.called' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'push'], 'link' => 'smartbarber://queue'],
        'smart.rebooking_due' => ['audience' => self::CUSTOMER, 'category' => 'reminders', 'channels' => ['in_app', 'push'], 'link' => 'smartbarber://rebook'],
        'membership.expiring' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'push', 'email'], 'link' => 'smartbarber://home/rewards'],
        'loyalty.reward_ready' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'push'], 'link' => 'smartbarber://home/rewards'],
        'nearby.welcome' => ['audience' => self::CUSTOMER, 'category' => 'offers', 'channels' => ['push', 'in_app'], 'link' => 'smartbarber://book?nearby={{event}}'],
        'pos.receipt' => ['audience' => self::CUSTOMER, 'category' => 'booking_updates', 'channels' => ['in_app', 'email', 'whatsapp'], 'link' => '{{receipt_url}}'],
        'marketing.campaign' => ['audience' => self::CUSTOMER, 'category' => 'offers', 'channels' => ['in_app', 'push'], 'marketing' => true, 'link' => '{{link}}'],
        'staff.new_booking' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'push'], 'link' => '/booking/{{booking}}'],
        'staff.time_off_requested' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'push', 'email'], 'link' => '/time-off'],
        'staff.time_off_decided' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'push'], 'link' => '/me/schedule'],
        'inventory.low_stock' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/inventory'],
        'billing.invoice_issued' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.payment_received' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.payment_failed' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.payment_overdue' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.grace_started' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.suspended' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.reactivated' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.cancelled' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.trial_ending' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.usage_warning' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'billing.limit_reached' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/billing'],
        'security.support_access' => ['audience' => self::STAFF, 'category' => 'staff_alerts', 'channels' => ['in_app', 'email'], 'link' => '/settings/support-access'],
    ];

    /** @return array{audience: string, category: string, channels: list<string>, marketing?: bool, link?: string}|null */
    public static function get(string $event): ?array
    {
        return self::EVENTS[$event] ?? null;
    }

    public static function isMarketing(string $event): bool
    {
        return (bool) (self::EVENTS[$event]['marketing'] ?? false);
    }
}
