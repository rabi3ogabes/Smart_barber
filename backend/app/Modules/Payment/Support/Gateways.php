<?php

namespace App\Modules\Payment\Support;

use App\Core\Contracts\PaymentGateway;
use App\Core\Providers\Fakes\FakePaymentGateway;
use App\Modules\Payment\Gateways\TapGateway;

/**
 * The configured gateways by provider key (`config/smartbarber.php` → payments). Only "fake" runs
 * without keys; it is refused in production.
 */
final class Gateways
{
    public static function default(): ?PaymentGateway
    {
        return self::get((string) config('smartbarber.payments.gateway', 'fake'));
    }

    public static function get(string $provider): ?PaymentGateway
    {
        return match ($provider) {
            'fake' => app()->isProduction() ? null : new FakePaymentGateway,
            'tap' => ($key = (string) config('smartbarber.payments.tap.secret_key')) !== '' ? new TapGateway($key) : null,
            default => null,
        };
    }
}
