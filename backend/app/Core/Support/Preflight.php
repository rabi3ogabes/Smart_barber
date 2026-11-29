<?php

namespace App\Core\Support;

/**
 * Production configuration check (Phase 15, ADR-020). `php artisan smartbarber:preflight` runs it
 * before every deploy migrates; any error stops the release. It reads config only — no network.
 */
final class Preflight
{
    /**
     * @return array{errors: list<string>, warnings: list<string>}
     */
    public static function check(): array
    {
        $errors = [];
        $warnings = [];
        $production = app()->isProduction();
        $fail = function (string $message) use (&$errors, &$warnings, $production): void {
            if ($production) {
                $errors[] = $message;
            } else {
                $warnings[] = $message;
            }
        };

        if (config('app.debug')) {
            $fail('APP_DEBUG is on: errors would show stack traces.');
        }
        if (blank(config('app.key'))) {
            $errors[] = 'APP_KEY is empty.';
        }

        foreach ([
            'PAYMENT_GATEWAY' => ['smartbarber.payments.gateway', ['fake']],
            'WHATSAPP_PROVIDER' => ['smartbarber.whatsapp.provider', ['fake']],
            'AI_IMAGE_PROVIDER' => ['smartbarber.ai.image_provider', ['fake']],
            'AI_TEXT_PROVIDER' => ['smartbarber.ai.text_provider', ['fake']],
            'SMS_PROVIDER' => ['smartbarber.sms.provider', ['log']],
            'QUEUE_CONNECTION' => ['queue.default', ['sync', 'null']],
            'CACHE_STORE' => ['cache.default', ['array', 'null', 'file']],
            'MAIL_MAILER' => ['mail.default', ['log', 'array']],
            'BROADCAST_CONNECTION' => ['broadcasting.default', ['log', 'null']],
        ] as $env => [$key, $bad]) {
            if (in_array((string) config($key), $bad, true)) {
                $fail("{$env} is \"".config($key).'", a development driver.');
            }
        }

        $required = [
            'TAP_SECRET_KEY' => config('smartbarber.payments.gateway') === 'tap' ? 'smartbarber.payments.tap.secret_key' : null,
            'WHATSAPP_APP_SECRET' => config('smartbarber.whatsapp.provider') === 'cloud_api' ? 'smartbarber.whatsapp.app_secret' : null,
            'WHATSAPP_VERIFY_TOKEN' => config('smartbarber.whatsapp.provider') === 'cloud_api' ? 'smartbarber.whatsapp.verify_token' : null,
            'OPENAI_API_KEY' => config('smartbarber.ai.image_provider') === 'openai' ? 'smartbarber.ai.openai.key' : null,
            'ANTHROPIC_API_KEY' => config('smartbarber.ai.text_provider') === 'anthropic' ? 'smartbarber.ai.anthropic.key' : null,
            'TWILIO_ACCOUNT_SID' => config('smartbarber.sms.provider') === 'twilio' ? 'smartbarber.sms.twilio.account_sid' : null,
            'TWILIO_AUTH_TOKEN' => config('smartbarber.sms.provider') === 'twilio' ? 'smartbarber.sms.twilio.auth_token' : null,
            'FCM_PROJECT_ID' => 'smartbarber.push.fcm.project_id',
            'FCM_CREDENTIALS' => 'smartbarber.push.fcm.credentials',
        ];
        foreach ($required as $env => $key) {
            if ($key !== null && blank(config($key))) {
                $fail("{$env} is empty.");
            }
        }

        $fcm = (string) config('smartbarber.push.fcm.credentials');
        if ($fcm !== '' && ! is_readable($fcm)) {
            $fail('FCM_CREDENTIALS points to a file this user cannot read: push is off.');
        }
        if (! config('session.secure')) {
            $fail('SESSION_SECURE_COOKIE is off: session cookies would travel over plain HTTP.');
        }
        if (filled(config('smartbarber.otp.review_phone'))) {
            $warnings[] = 'The app-store review sign-in (OTP_REVIEW_PHONE) is on. Clear it after the review.';
        }
        if (blank(config('sentry.dsn'))) {
            $warnings[] = 'SENTRY_LARAVEL_DSN is empty: errors are not reported.';
        }
        if (config('filesystems.disks.'.config('filesystems.media_disk').'.driver') === 'local') {
            $warnings[] = 'Media is on the local disk: photos are not in object storage and would not survive losing this server.';
        }

        return ['errors' => $errors, 'warnings' => $warnings];
    }
}
