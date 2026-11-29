<?php

namespace App\Modules\Payment\Events;

use App\Core\Payments\GatewayWebhook;

/**
 * A verified gateway webhook whose reference is not a salon payment. Higher modules (Billing's
 * platform invoices) may claim it by returning true from their listener; the Payment module never
 * depends on them.
 */
final class GatewayWebhookUnmatched
{
    public function __construct(public readonly string $provider, public readonly GatewayWebhook $webhook) {}
}
