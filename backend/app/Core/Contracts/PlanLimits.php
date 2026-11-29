<?php

namespace App\Core\Contracts;

/**
 * Plan allowances (Phase 14, ADR-019), asked by lower modules before they add something that a
 * plan limits: a branch, a staff seat, stored bytes, a WhatsApp message. Billing implements it; a
 * salon without a subscription has no limits. Bookings are never limited here (rule: never block a
 * salon from taking bookings).
 */
interface PlanLimits
{
    public const BRANCHES = 'branches';

    public const STAFF_SEATS = 'staff_seats';

    public const BOOKINGS = 'bookings_per_month';

    public const AI_GENERATIONS = 'ai_generations_per_month';

    public const WHATSAPP = 'whatsapp_messages_per_month';

    public const STORAGE = 'storage_gb';

    /** Throws PLAN_LIMIT_REACHED when adding $quantity (bytes for storage) would pass the limit. */
    public function assertCanAdd(int $salonId, string $limit, int $quantity = 1): void;

    public function allows(int $salonId, string $limit, int $quantity = 1): bool;
}
