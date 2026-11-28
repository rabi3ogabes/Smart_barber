<?php

namespace App\Core\Payments;

/**
 * A provider webhook, normalised. [eventId] is unique per provider and per state change, so a
 * replayed delivery is recognised and ignored.
 */
final readonly class GatewayWebhook
{
    /**
     * @param  'succeeded'|'failed'|'pending'  $status
     */
    public function __construct(
        public string $eventId,
        public string $type,
        public string $reference,
        public string $status,
        public ?int $amountMinor = null,
        public ?string $currency = null,
    ) {}
}
