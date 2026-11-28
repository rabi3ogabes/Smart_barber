<?php

namespace App\Core\Providers\Fakes;

use App\Core\Contracts\PaymentGateway;
use App\Core\Money\Money;
use App\Core\Payments\GatewayWebhook;
use Illuminate\Support\Str;

/**
 * Local and test gateway. Webhooks are signed with HMAC-SHA256 of the raw body using the app key,
 * in the `x-fake-signature` header. Body: {"id","type","reference","status","amount","currency"}.
 */
final class FakePaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function createCheckout(Money $amount, string $description, string $returnUrl, string $webhookUrl, array $metadata = []): array
    {
        $reference = 'fake_'.Str::ulid();

        return ['reference' => $reference, 'redirect_url' => $returnUrl.(str_contains($returnUrl, '?') ? '&' : '?').'reference='.$reference];
    }

    public function refund(string $reference, Money $amount): array
    {
        return ['reference' => 'fake_refund_'.Str::ulid(), 'status' => 'succeeded'];
    }

    public function verifyWebhook(string $payload, array $headers): bool
    {
        $given = $headers['x-fake-signature'] ?? '';

        return $given !== '' && hash_equals(self::sign($payload), $given);
    }

    public function parseWebhook(string $payload): GatewayWebhook
    {
        $d = (array) json_decode($payload, true);

        return new GatewayWebhook(
            (string) ($d['id'] ?? ''), (string) ($d['type'] ?? 'charge'), (string) ($d['reference'] ?? ''),
            in_array($d['status'] ?? null, ['succeeded', 'failed'], true) ? $d['status'] : 'pending',
            isset($d['amount']) ? (int) $d['amount'] : null, isset($d['currency']) ? (string) $d['currency'] : null,
        );
    }

    public static function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, (string) config('app.key'));
    }
}
