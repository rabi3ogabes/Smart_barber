<?php

namespace App\Core\Navigation;

use App\Core\Authorization\Access;
use App\Core\Features\Feature;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;

/**
 * Dashboard sidebar, filtered on the server by permission and salon feature.
 * Items whose phase has not shipped yet are marked `available: false` (shown as "Soon").
 */
final class Menu
{
    /** Phases already delivered; an item is clickable when its phase is in this list. */
    private const SHIPPED_PHASES = [1, 2, 3, 4, 5, 6, 7, 9, 10, 11, 12, 13, 14, 16];

    /**
     * @return list<array{key: string, label: string, icon: string, items: list<array<string, mixed>>}>
     */
    public static function definition(): array
    {
        return [
            ['key' => 'overview', 'label' => 'nav.group.overview', 'icon' => 'layout-grid', 'items' => [
                ['key' => 'dashboard', 'label' => 'nav.dashboard', 'icon' => 'layout-grid', 'href' => '/', 'permission' => 'dashboard.view', 'phase' => 1],
                ['key' => 'calendar', 'label' => 'nav.calendar', 'icon' => 'calendar', 'href' => '/calendar', 'permission' => 'booking.view', 'phase' => 4],
                ['key' => 'bookings', 'label' => 'nav.bookings', 'icon' => 'calendar-check', 'href' => '/bookings', 'permission' => 'booking.view', 'phase' => 4, 'badge' => 'bookings_pending'],
                ['key' => 'queue', 'label' => 'nav.queue', 'icon' => 'users-round', 'href' => '/queue', 'permission' => 'queue.view', 'feature' => Feature::SMART_QUEUE, 'phase' => 10, 'badge' => 'queue_waiting'],
            ]],
            ['key' => 'sales', 'label' => 'nav.group.sales', 'icon' => 'receipt', 'items' => [
                ['key' => 'pos', 'label' => 'nav.pos', 'icon' => 'credit-card', 'href' => '/pos', 'permission' => 'pos.access', 'phase' => 6],
                ['key' => 'invoices', 'label' => 'nav.invoices', 'icon' => 'receipt', 'href' => '/invoices', 'permission' => 'invoice.view', 'phase' => 6],
                ['key' => 'cash_shifts', 'label' => 'nav.cash_shifts', 'icon' => 'wallet', 'href' => '/cash-shifts', 'permission' => 'cash_shift.operate', 'phase' => 6],
            ]],
            ['key' => 'customers', 'label' => 'nav.group.customers', 'icon' => 'contact', 'items' => [
                ['key' => 'customers', 'label' => 'nav.customers', 'icon' => 'contact', 'href' => '/customers', 'permission' => 'customer.view', 'phase' => 4],
                ['key' => 'reviews', 'label' => 'nav.reviews', 'icon' => 'star', 'href' => '/reviews', 'permission' => 'review.moderate', 'phase' => 5],
                ['key' => 'loyalty', 'label' => 'nav.loyalty', 'icon' => 'gift', 'href' => '/loyalty', 'permission' => 'loyalty.view', 'feature' => Feature::LOYALTY, 'phase' => 7],
                // Phase 16: shown without the add-on too, so the page can offer it (ADR-021).
                ['key' => 'wallet', 'label' => 'nav.wallet', 'icon' => 'wallet-cards', 'href' => '/wallet', 'permission' => 'loyalty.view', 'phase' => 16],
                ['key' => 'nearby', 'label' => 'nav.nearby', 'icon' => 'map-pin', 'href' => '/nearby', 'permission' => 'loyalty.view', 'phase' => 16],
                ['key' => 'memberships', 'label' => 'nav.memberships', 'icon' => 'badge-check', 'href' => '/memberships', 'permission' => 'membership.view', 'feature' => Feature::MEMBERSHIP, 'phase' => 7],
                ['key' => 'marketing', 'label' => 'nav.marketing', 'icon' => 'megaphone', 'href' => '/marketing', 'permission' => 'campaign.view', 'feature' => Feature::MARKETING, 'phase' => 11],
                ['key' => 'ai_studio', 'label' => 'nav.ai_studio', 'icon' => 'sparkles', 'href' => '/ai-studio', 'permission' => 'ai_studio.manage', 'feature' => Feature::AI_STUDIO, 'phase' => 9],
            ]],
            ['key' => 'team', 'label' => 'nav.group.team', 'icon' => 'scissors', 'items' => [
                ['key' => 'products', 'label' => 'nav.products', 'icon' => 'package', 'href' => '/products', 'permission' => 'inventory.view', 'phase' => 6],
                ['key' => 'services', 'label' => 'nav.services', 'icon' => 'scissors', 'href' => '/services', 'permission' => 'service.view', 'phase' => 3],
                ['key' => 'staff', 'label' => 'nav.staff', 'icon' => 'users', 'href' => '/staff', 'permission' => 'staff.view', 'phase' => 2],
                ['key' => 'schedules', 'label' => 'nav.schedules', 'icon' => 'clock', 'href' => '/schedules', 'permission' => 'schedule.view', 'phase' => 2],
                ['key' => 'time_off', 'label' => 'nav.time_off', 'icon' => 'calendar', 'href' => '/time-off', 'permission' => 'schedule.view', 'phase' => 2],
                ['key' => 'commissions', 'label' => 'nav.commissions', 'icon' => 'percent', 'href' => '/commissions', 'permission' => 'commission.view', 'feature' => Feature::COMMISSION, 'phase' => 13],
                ['key' => 'inventory', 'label' => 'nav.inventory', 'icon' => 'package', 'href' => '/inventory', 'permission' => 'inventory.view', 'feature' => Feature::INVENTORY, 'phase' => 13],
            ]],
            ['key' => 'insights', 'label' => 'nav.group.insights', 'icon' => 'chart', 'items' => [
                ['key' => 'sales_report', 'label' => 'nav.sales_report', 'icon' => 'receipt', 'href' => '/reports/sales', 'permission' => 'report.sales.view', 'phase' => 6],
                ['key' => 'reports', 'label' => 'nav.reports', 'icon' => 'chart', 'href' => '/reports', 'permission' => 'analytics.view', 'phase' => 12],
                ['key' => 'assistant', 'label' => 'nav.assistant', 'icon' => 'message', 'href' => '/assistant', 'permission' => 'assistant.use', 'feature' => Feature::ASSISTANT, 'phase' => 12],
            ]],
            ['key' => 'admin', 'label' => 'nav.group.admin', 'icon' => 'settings', 'items' => [
                ['key' => 'branches', 'label' => 'nav.branches', 'icon' => 'store', 'href' => '/branches', 'permission' => 'branch.view', 'phase' => 2],
                ['key' => 'settings', 'label' => 'nav.settings', 'icon' => 'settings', 'href' => '/settings/salon', 'permission' => 'salon.settings.view', 'phase' => 2],
                ['key' => 'pos_settings', 'label' => 'nav.pos_settings', 'icon' => 'credit-card', 'href' => '/settings/pos', 'permission' => 'salon.settings.view', 'phase' => 6],
                ['key' => 'smart_settings', 'label' => 'nav.smart_settings', 'icon' => 'sparkles', 'href' => '/settings/smart', 'permission' => 'salon.settings.view', 'phase' => 10],
                ['key' => 'notification_settings', 'label' => 'nav.notification_settings', 'icon' => 'bell', 'href' => '/settings/notifications', 'permission' => 'notification.templates.manage', 'phase' => 11],
                ['key' => 'whatsapp_settings', 'label' => 'nav.whatsapp_settings', 'icon' => 'message', 'href' => '/settings/whatsapp', 'permission' => 'whatsapp.settings.manage', 'feature' => Feature::WHATSAPP, 'phase' => 11],
                ['key' => 'audit_log', 'label' => 'nav.audit_log', 'icon' => 'shield', 'href' => '/audit-log', 'permission' => 'audit_log.view', 'phase' => 2],
                ['key' => 'billing', 'label' => 'nav.billing', 'icon' => 'wallet', 'href' => '/settings/billing', 'permission' => 'billing.view', 'phase' => 14],
                ['key' => 'support_access', 'label' => 'nav.support_access', 'icon' => 'shield', 'href' => '/settings/support-access', 'permission' => 'salon.settings.view', 'phase' => 14],
            ]],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function for(User $user, Salon $salon): array
    {
        $permissions = array_flip(Access::permissions($user));
        $features = array_flip(Feature::enabledFor($salon));
        $groups = [];

        foreach (self::definition() as $group) {
            $items = [];
            foreach ($group['items'] as $item) {
                if (! isset($permissions[$item['permission']])) {
                    continue;
                }
                if (isset($item['feature']) && ! isset($features[$item['feature']])) {
                    continue;
                }
                $items[] = [
                    'key' => $item['key'],
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'href' => $item['href'],
                    'badge' => $item['badge'] ?? null,
                    'available' => in_array($item['phase'], self::SHIPPED_PHASES, true),
                ];
            }
            if ($items !== []) {
                $groups[] = ['key' => $group['key'], 'label' => $group['label'], 'icon' => $group['icon'], 'items' => $items];
            }
        }

        return $groups;
    }
}
