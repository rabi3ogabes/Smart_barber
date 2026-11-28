<?php

namespace App\Modules\Payment\Gateways;

use App\Core\Contracts\PaymentGateway;
use App\Core\Money\Money;
use App\Core\Payments\GatewayWebhook;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Tap Payments (GCC, supports QAR, tokenisation and refunds by API) — ADR-011.
 *
 * Charges: POST /v2/charges with `source.id = src_all` (hosted page), `redirect.url` and `post.url`
 * (webhook). Refunds: POST /v2/refunds. Webhooks carry a `hashstring` header: HMAC-SHA256, keyed
 * with the secret key, of
 *   x_id{id}x_amount{amount}x_currency{currency}x_gateway_reference{reference.gateway}
 *   x_payment_reference{reference.payment}x_status{status}x_created{transaction.created}
 * with the amount formatted to the currency's decimals. Verify against Tap's sandbox before go-live.
 */
final class TapGateway implements PaymentGateway
{
    public function __construct(private readonly string $secretKey, private readonly string $baseUrl = 'https://api.tap.company/v2') {}

    public function name(): string
    {
        return 'tap';
    }

    public function createCheckout(Money $amount, string $description, string $returnUrl, string $webhookUrl, array $metadata = []): array
    {
        $res = Http::withToken($this->secretKey)->acceptJson()->timeout(15)->post($this->baseUrl.'/charges', [
            'amount' => (float) $amount->toDecimal(),
            'currency' => $amount->currency(),
            'description' => mb_substr($description, 0, 200),
            'customer_initiated' => true,
            'threeDSecure' => true,
            'metadata' => $metadata,
            'reference' => ['transaction' => $metadata['payment'] ?? null, 'order' => $metadata['order'] ?? null],
            'customer' => ['first_name' => $metadata['customer'] ?? 'Customer'],
            'source' => ['id' => 'src_all'],
            'post' => ['url' => $webhookUrl],
            'redirect' => ['url' => $returnUrl],
        ]);
        $id = $res->json('id');
        $url = $res->json('transaction.url');
        if (! $res->successful() || ! is_string($id) || ! is_string($url)) {
            throw new RuntimeException('Tap charge failed: HTTP '.$res->status());
        }

        return ['reference' => $id, 'redirect_url' => $url];
    }

    public function refund(string $reference, Money $amount): array
    {
        $res = Http::withToken($this->secretKey)->acceptJson()->timeout(15)->post($this->baseUrl.'/refunds', [
            'charge_id' => $reference,
            'amount' => (float) $amount->toDecimal(),
            'currency' => $amount->currency(),
            'reason' => 'requested_by_customer',
        ]);
        if (! $res->successful() || ! is_string($res->json('id'))) {
            throw new RuntimeException('Tap refund failed: HTTP '.$res->status());
        }
        $status = strtoupper((string) $res->json('status'));

        return ['reference' => (string) $res->json('id'), 'status' => match ($status) {
            'REFUNDED', 'SUCCEEDED', 'CAPTURED' => 'succeeded',
            'FAILED', 'DECLINED', 'CANCELLED' => 'failed',
            default => 'pending',
        }];
    }

    public function verifyWebhook(string $payload, array $headers): bool
    {
        $given = $headers['hashstring'] ?? '';
        $d = json_decode($payload, true);
        if ($given === '' || ! is_array($d)) {
            return false;
        }

        return hash_equals(self::hashString($d, $this->secretKey), $given);
    }

    public function parseWebhook(string $payload): GatewayWebhook
    {
        $d = (array) json_decode($payload, true);
        $status = strtoupper((string) ($d['status'] ?? ''));
        $id = (string) ($d['id'] ?? '');
        $currency = (string) ($d['currency'] ?? '');

        return new GatewayWebhook(
            eventId: $id.':'.$status,
            type: str_starts_with($id, 're_') ? 'refund' : 'charge',
            reference: $id,
            status: match ($status) {
                'CAPTURED', 'REFUNDED' => 'succeeded',
                'INITIATED', 'IN_PROGRESS', 'PENDING' => 'pending',
                default => 'failed',
            },
            amountMinor: isset($d['amount']) && $currency !== '' ? Money::ofMajor((string) $d['amount'], $currency)->minor() : null,
            currency: $currency !== '' ? $currency : null,
        );
    }

    /**
     * @param  array<string, mixed>  $d
     */
    public static function hashString(array $d, string $secretKey): string
    {
        $currency = (string) ($d['currency'] ?? '');
        $decimals = in_array($currency, ['KWD', 'BHD', 'OMR', 'JOD'], true) ? 3 : 2;
        $amount = number_format((float) ($d['amount'] ?? 0), $decimals, '.', '');
        $string = 'x_id'.($d['id'] ?? '')
            .'x_amount'.$amount
            .'x_currency'.$currency
            .'x_gateway_reference'.($d['reference']['gateway'] ?? '')
            .'x_payment_reference'.($d['reference']['payment'] ?? '')
            .'x_status'.($d['status'] ?? '')
            .'x_created'.($d['transaction']['created'] ?? '');

        return hash_hmac('sha256', $string, $secretKey);
    }
}
