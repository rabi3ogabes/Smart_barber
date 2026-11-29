<?php

use App\Core\Contracts\OtpProvider;
use App\Core\CoreServiceProvider;
use App\Core\Identity\Jobs\SendOtpJob;
use App\Core\Providers\Sms\SmsOtpProvider;
use App\Core\Providers\Sms\TwilioSmsProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('sends through the Twilio Messages API with the messaging service', function () {
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201)]);

    $sid = (new TwilioSmsProvider('AC1', 'tok', 'MG9'))->send('+97455123456', 'hello');

    expect($sid)->toBe('SM123');
    Http::assertSent(fn (Request $r) => $r->url() === 'https://api.twilio.com/2010-04-01/Accounts/AC1/Messages.json'
        && $r['To'] === '+97455123456' && $r['Body'] === 'hello' && $r['MessagingServiceSid'] === 'MG9' && ! isset($r['From'])
        && $r->hasHeader('Authorization', 'Basic '.base64_encode('AC1:tok')));
});

it('throws on a Twilio error so the queued job retries, without leaking the message', function () {
    Http::fake(['api.twilio.com/*' => Http::response(['code' => 21211, 'message' => 'Invalid To'], 400)]);

    expect(fn () => (new TwilioSmsProvider('AC1', 'tok', '', '+15550001'))->send('+97455123456', '123456 is your code'))
        ->toThrow(RuntimeException::class, 'HTTP 400 code 21211')
        ->and(fn () => (new TwilioSmsProvider('AC1', 'tok', '', '+15550001'))->send('+97455123456', '123456 is your code'))
        ->not->toThrow(RuntimeException::class, '123456');
});

it('refuses to start without credentials', function () {
    expect(fn () => new TwilioSmsProvider('', 'tok', 'MG9'))->toThrow(RuntimeException::class);
});

it('texts the sign-in code in the customer language when SMS is configured', function () {
    config(['smartbarber.sms.provider' => 'twilio', 'smartbarber.sms.twilio' => ['account_sid' => 'AC1', 'auth_token' => 'tok', 'messaging_service_sid' => 'MG9', 'from' => '']]);
    app()->forgetInstance(OtpProvider::class);
    (new CoreServiceProvider(app()))->register();
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);

    expect(app(OtpProvider::class))->toBeInstanceOf(SmsOtpProvider::class);
    (new SendOtpJob('+97455123456', '482913', 'ar'))->handle(app(OtpProvider::class));

    Http::assertSent(fn (Request $r) => str_contains((string) $r['Body'], '482913') && str_contains((string) $r['Body'], 'سمارت باربر'));
});
