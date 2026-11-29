<?php

namespace App\Core\Providers\Sms;

use App\Core\Contracts\OtpProvider;
use App\Core\Contracts\SmsProvider;

/**
 * Sign-in codes by SMS, in the customer's language (ADR-020).
 */
final class SmsOtpProvider implements OtpProvider
{
    public function __construct(private readonly SmsProvider $sms) {}

    public function send(string $phone, string $code, string $locale): void
    {
        $this->sms->send($phone, __('auth.otp_sms', ['code' => $code, 'minutes' => (int) config('smartbarber.otp.ttl_minutes')], in_array($locale, ['ar', 'en'], true) ? $locale : 'ar'));
    }
}
