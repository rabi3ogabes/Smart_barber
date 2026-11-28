<?php

namespace App\Core\Contracts;

use App\Core\Money\Money;
use App\Core\Payments\GatewayWebhook;

/**
 * Online payment provider (Phase 6, ADR-011). Card terminals and cash never touch a gateway: they
 * are recorded as payments directly, so the POS works without any integration (risks.md #5).
 */
interface PaymentGateway
{
    /** Short provider key used in URLs, `payments.provider` and `gateway_webhook_events.provider`. */
    public function name(): string;

    /**
     * Start a hosted checkout.
     *
     * @param  array<string, string>  $metadata
     * @return array{reference: string, redirect_url: string}
     */
    public function createCheckout(Money $amount, string $description, string $returnUrl, string $webhookUrl, array $metadata = []): array;

    /**
     * @return array{reference: string, status: string} status: succeeded, pending or failed
     */
    public function refund(string $reference, Money $amount): array;

    /**
     * @param  array<string, string>  $headers  lower-case header names
     */
    public function verifyWebhook(string $payload, array $headers): bool;

    /** Reads a verified webhook body. */
    public function parseWebhook(string $payload): GatewayWebhook;
}
