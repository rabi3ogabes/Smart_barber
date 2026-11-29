<?php

use App\Core\Support\Preflight;

function productionReadyConfig(): void
{
    config([
        'app.debug' => false,
        'smartbarber.payments.gateway' => 'tap', 'smartbarber.payments.tap.secret_key' => 'sk_live_x',
        'smartbarber.whatsapp.provider' => 'cloud_api', 'smartbarber.whatsapp.app_secret' => 's', 'smartbarber.whatsapp.verify_token' => 't',
        'smartbarber.ai.image_provider' => 'openai', 'smartbarber.ai.openai.key' => 'k',
        'smartbarber.ai.text_provider' => 'anthropic', 'smartbarber.ai.anthropic.key' => 'k',
        'smartbarber.sms.provider' => 'twilio', 'smartbarber.sms.twilio.account_sid' => 'AC1', 'smartbarber.sms.twilio.auth_token' => 'tok',
        'smartbarber.push.fcm.project_id' => 'p', 'smartbarber.push.fcm.credentials' => base_path('composer.json'),
        'queue.default' => 'redis', 'cache.default' => 'redis', 'mail.default' => 'smtp', 'broadcasting.default' => 'reverb',
        'session.secure' => true,
    ]);
}

it('passes a production-ready configuration', function () {
    app()->detectEnvironment(fn () => 'production');
    productionReadyConfig();

    expect(Preflight::check()['errors'])->toBe([]);
});

it('blocks a production release with a fake gateway, the log SMS driver or a missing key', function () {
    app()->detectEnvironment(fn () => 'production');
    productionReadyConfig();
    config(['smartbarber.payments.gateway' => 'fake', 'smartbarber.sms.provider' => 'log', 'smartbarber.ai.openai.key' => '', 'app.debug' => true]);

    $errors = implode("\n", Preflight::check()['errors']);

    expect($errors)->toContain('PAYMENT_GATEWAY')->toContain('SMS_PROVIDER')->toContain('OPENAI_API_KEY')->toContain('APP_DEBUG');
    $this->artisan('smartbarber:preflight')->assertExitCode(1);
});

it('only warns outside production', function () {
    config(['smartbarber.payments.gateway' => 'fake']);

    expect(Preflight::check()['errors'])->toBe([])
        ->and(implode("\n", Preflight::check()['warnings']))->toContain('PAYMENT_GATEWAY');
    $this->artisan('smartbarber:preflight')->assertExitCode(0);
});

it('warns while the app-store review sign-in is on', function () {
    app()->detectEnvironment(fn () => 'production');
    productionReadyConfig();
    config(['smartbarber.otp.review_phone' => '+97450000000']);

    expect(Preflight::check()['errors'])->toBe([])
        ->and(implode("\n", Preflight::check()['warnings']))->toContain('OTP_REVIEW_PHONE');
});
