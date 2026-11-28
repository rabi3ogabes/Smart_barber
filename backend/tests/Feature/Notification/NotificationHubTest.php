<?php

use App\Core\Contracts\PushProvider;
use App\Core\Contracts\WhatsAppProvider;
use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\Device;
use App\Core\Identity\Models\User;
use App\Core\Providers\Fakes\FakeWhatsAppProvider;
use App\Core\Providers\Fakes\LogPushProvider;
use App\Core\Settings\Settings;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Jobs\SendBookingReminder;
use App\Modules\Booking\Models\Booking;
use App\Modules\Notification\Jobs\SendNotification;
use App\Modules\Notification\Jobs\SyncWhatsAppTemplates;
use App\Modules\Notification\Models\InAppNotification;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Models\NotificationTemplate;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Models\WhatsAppContact;
use App\Modules\Notification\NotificationService;
use App\Modules\Notification\Support\ConsentLedger;
use App\Modules\Notification\Support\TemplateRenderer;
use App\Modules\Staff\Actions\RequestTimeOff;
use App\Modules\Staff\Enums\TimeOffType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Support\BookingFixture as F;

const FSI = "\u{2068}";
const PDI = "\u{2069}";

/** The fixture customer with the app (English unless said), one phone registered for push. */
function hub(object $test, string $locale = 'en'): array
{
    $f = F::make($test);
    // Reminders are queued with a delay; the sync test queue would send them at once.
    Bus::fake([SendBookingReminder::class]);
    $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => $locale]);
    $f->run(fn () => $f->customer->forceFill(['customer_account_id' => $account->id, 'locale' => $locale])->save());
    Device::query()->forceCreate(['owner_type' => 'customer_account', 'owner_id' => $account->id, 'app' => 'customer', 'platform' => 'android', 'fcm_token' => 'tok-ali', 'locale' => $locale]);
    $push = new LogPushProvider;
    app()->instance(PushProvider::class, $push);
    $wa = new FakeWhatsAppProvider;
    app()->instance(WhatsAppProvider::class, $wa);

    return [$f, $account, $push, $wa];
}

function bookFor(F $f, string $local = '15:00', BookingSource $source = BookingSource::App): Booking
{
    return $f->run(fn () => app(CreateBooking::class)($f->branch, $f->customer, $f->haircut(), CarbonImmutable::parse(F::day(3).' '.$local, 'Asia/Qatar'), $source, $f->barberA, null));
}

function sentLogs(F $f, string $event): array
{
    return $f->run(fn () => NotificationLog::query()->where('event_key', $event)->orderBy('id')->get()->mapWithKeys(fn ($l) => [$l->channel => $l->reason ?? $l->status])->all());
}

/** WhatsApp on, an active account with an approved Arabic and English booking template mapped to the event. */
function whatsappReady(F $f): WhatsAppAccount
{
    Feature::enable($f->salon, Feature::WHATSAPP);

    return $f->run(function () {
        $account = WhatsAppAccount::query()->create(['waba_id' => 'WABA1', 'phone_number_id' => 'PN1', 'display_number' => '+97444000000', 'credentials' => 'secret-token', 'status' => 'active']);
        foreach (['ar', 'en'] as $lang) {
            $account->templates()->create(['name' => 'booking_confirmed', 'language' => $lang, 'category' => 'utility', 'status' => 'approved', 'components' => [], 'body_params' => 3, 'synced_at' => now()]);
            NotificationTemplate::query()->create(['event_key' => 'booking.confirmed', 'channel' => 'whatsapp', 'locale' => $lang, 'body' => 'name,date,time', 'whatsapp_template' => 'booking_confirmed']);
        }

        return $account;
    });
}

function signedWebhook(object $test, array $payload): TestResponse
{
    $raw = json_encode($payload);

    return $test->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret')], $raw);
}

function wa(string $phoneNumberId, array $value): array
{
    return ['object' => 'whatsapp_business_account', 'entry' => [['id' => 'WABA1', 'changes' => [['field' => 'messages', 'value' => ['metadata' => ['phone_number_id' => $phoneNumberId]] + $value]]]]];
}

it('routes a booking confirmation to the in-app centre and push, logging every channel', function () {
    [$f, $account, $push] = hub($this);
    $booking = bookFor($f);

    expect(sentLogs($f, 'booking.confirmed'))->toBe(['in_app' => 'delivered', 'push' => 'sent', 'whatsapp' => 'feature_off']);
    $sent = $push->sent[0];
    expect($sent['token'])->toBe('tok-ali')->and($sent['title'])->toBe('Booking confirmed')
        ->and($sent['body'])->toContain('15:00')->toContain('Salon salon-a')->not->toContain('{{')
        ->and($sent['data'])->toMatchArray(['link' => 'smartbarber://booking/'.$booking->public_id, 'event' => 'booking.confirmed']);
    // The barber hears about an app booking.
    expect($f->run(fn () => InAppNotification::query()->where('event_key', 'staff.new_booking')->sole()->title))->toBe('حجز جديد');

    $h = $this->customerHeaders($account);
    $list = $this->getJson('/api/v1/customer/notifications?salon=salon-a', $h)->assertOk()->assertJsonPath('meta.unread', 1)
        ->assertJsonPath('data.0.title', 'Booking confirmed')->assertJsonPath('data.0.link', 'smartbarber://booking/'.$booking->public_id);
    $id = $list->json('data.0.id');
    $this->postJson("/api/v1/customer/notifications/{$id}/read?salon=salon-a", [], $h)->assertOk()->assertJsonPath('data.read', true);
    $this->getJson('/api/v1/customer/notifications/unread?salon=salon-a', $h)->assertJsonPath('data.unread', 0);
    app('auth')->forgetGuards();
    $other = CustomerAccount::query()->create(['phone' => '+97455999999', 'locale' => 'en']);
    $this->postJson("/api/v1/customer/notifications/{$id}/read?salon=salon-a", [], $this->customerHeaders($other))->assertNotFound();
});

it('respects the customer’s app preferences and never repeats the same message', function () {
    [$f, $account] = hub($this);
    $account->forceFill(['notification_preferences' => ['booking_updates' => false]])->save();
    bookFor($f);
    expect(sentLogs($f, 'booking.confirmed'))->toBe(['in_app' => 'preference_off', 'push' => 'preference_off', 'whatsapp' => 'preference_off']);

    $account->forceFill(['notification_preferences' => []])->save();
    $service = app(NotificationService::class);
    $f->run(fn () => $service->notify($f->customer, 'smart.rebooking_due', ['interval_days' => 28, 'dedupe' => 'x1']));
    $f->run(fn () => $service->notify($f->customer, 'smart.rebooking_due', ['interval_days' => 28, 'dedupe' => 'x1']));
    expect($f->run(fn () => NotificationLog::query()->where('event_key', 'smart.rebooking_due')->count()))->toBe(2); // in_app + push, once
});

it('renders Arabic with isolated values, uses the salon’s own wording, and follows its channels', function () {
    [$f, , $push] = hub($this, 'ar');
    $f->run(fn () => NotificationTemplate::query()->create(['event_key' => 'booking.confirmed', 'channel' => 'push', 'locale' => 'ar', 'subject' => 'أهلاً {{name}}', 'body' => 'موعدك {{time}} مع {{barber_name}}']));
    $f->run(fn () => Settings::set($f->salon, 'notifications.channels', ['booking.confirmed' => ['push']]));
    bookFor($f, '16:30');

    expect(sentLogs($f, 'booking.confirmed'))->toBe(['push' => 'sent'])
        ->and($push->sent[0]['title'])->toBe('أهلاً '.FSI.'Ali'.PDI)
        ->and($push->sent[0]['body'])->toStartWith('موعدك '.FSI.'16:30'.PDI.' مع '.FSI);

    // Platform default in Arabic: every value isolated; English untouched.
    expect(TemplateRenderer::fill('نراك {{date}} الساعة {{time}}', ['date' => 'الأحد 29 نوفمبر', 'time' => '14:00'], 'ar'))->toBe('نراك '.FSI.'الأحد 29 نوفمبر'.PDI.' الساعة '.FSI.'14:00'.PDI)
        ->and(TemplateRenderer::fill('At {{time}} with {{x}}', ['time' => '14:00', 'x' => ['ar' => 'يوسف', 'en' => 'Yousef']], 'en'))->toBe('At 14:00 with Yousef')
        ->and($f->run(fn () => TemplateRenderer::render('booking.cancelled', 'push', 'ar', ['salon_name' => 'النخبة', 'date' => 'الأحد', 'time' => '14:00']))['body'])
        ->toBe('أُلغي حجزك في '.FSI.'النخبة'.PDI.' يوم '.FSI.'الأحد'.PDI.' الساعة '.FSI.'14:00'.PDI.'.');
});

it('sends WhatsApp only with the customer’s opt-in, from the salon’s number, as an approved template', function () {
    [$f, $account, , $wa] = hub($this);
    whatsappReady($f);
    bookFor($f, '15:00');
    expect(sentLogs($f, 'booking.confirmed')['whatsapp'])->toBe('no_consent');

    $h = $this->customerHeaders($account);
    $this->getJson('/api/v1/customer/communication-consents?salon=salon-a', $h)->assertOk()->assertJsonPath('data.whatsapp_available', true)->assertJsonPath('data.whatsapp_updates', false);
    $this->putJson('/api/v1/customer/communication-consents?salon=salon-a', ['whatsapp_updates' => true], $h)->assertOk()->assertJsonPath('data.whatsapp_updates', true)->assertJsonPath('data.whatsapp_offers', false);
    $f->run(fn () => NotificationLog::query()->delete());
    bookFor($f, '17:00');

    expect(sentLogs($f, 'booking.confirmed')['whatsapp'])->toBe('sent')
        ->and($wa->sent)->toHaveCount(1)
        ->and($wa->sent[0])->toMatchArray(['from' => 'PN1', 'to' => '97455000001', 'template' => 'booking_confirmed', 'language' => 'en'])
        ->and($wa->sent[0]['parameters'][0])->toBe('Ali')->and($wa->sent[0]['parameters'][2])->toBe('17:00');
});

it('isolates every WhatsApp template parameter for an Arabic customer', function () {
    [$f, $account, , $wa] = hub($this, 'ar');
    whatsappReady($f);
    $f->run(fn () => ConsentLedger::record($f->customer, 'whatsapp', 'all', true, 'app', $account));
    bookFor($f, '15:00');

    expect($wa->sent)->toHaveCount(1)
        ->and($wa->sent[0])->toMatchArray(['template' => 'booking_confirmed', 'language' => 'ar'])
        ->and($wa->sent[0]['parameters'][0])->toBe(FSI.'Ali'.PDI)
        ->and($wa->sent[0]['parameters'][2])->toBe(FSI.'15:00'.PDI);
});

it('updates delivery from signed webhooks, once, and honours STOP and START', function () {
    [$f, $account, , $wa] = hub($this);
    whatsappReady($f);
    config(['smartbarber.whatsapp.app_secret' => 'app-secret']);
    $f->run(fn () => ConsentLedger::record($f->customer, 'whatsapp', 'all', true, 'staff'));
    bookFor($f);
    $log = $f->run(fn () => NotificationLog::query()->where('channel', 'whatsapp')->sole());
    $wamid = $log->provider_message_id;

    $delivered = wa('PN1', ['statuses' => [['id' => $wamid, 'status' => 'delivered', 'timestamp' => (string) now()->timestamp]]]);
    $raw = json_encode($delivered);
    $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad'], $raw)->assertStatus(401);
    expect($f->run(fn () => $log->fresh()->status))->toBe('sent');
    signedWebhook($this, $delivered)->assertOk();
    signedWebhook($this, wa('PN1', ['statuses' => [['id' => $wamid, 'status' => 'read', 'timestamp' => (string) now()->timestamp]]]))->assertOk();
    signedWebhook($this, $delivered)->assertOk(); // redelivered late: never moves back
    $fresh = $f->run(fn () => $log->fresh());
    expect($fresh->status)->toBe('read')->and($fresh->delivered_at)->not->toBeNull()->and($fresh->read_at)->not->toBeNull();

    // "STOP" opts out; nothing else goes on WhatsApp; "START" opts back in.
    signedWebhook($this, wa('PN1', ['messages' => [['from' => '97455000001', 'id' => 'in-1', 'timestamp' => (string) now()->timestamp, 'type' => 'text', 'text' => ['body' => 'stop']]]]))->assertOk();
    $f->run(fn () => NotificationLog::query()->delete());
    bookFor($f, '17:00');
    expect(sentLogs($f, 'booking.confirmed')['whatsapp'])->toBe('opted_out');
    signedWebhook($this, wa('PN1', ['messages' => [['from' => '97455000001', 'id' => 'in-2', 'timestamp' => (string) now()->timestamp, 'type' => 'text', 'text' => ['body' => 'ابدأ']]]]))->assertOk();
    $f->run(fn () => NotificationLog::query()->delete());
    bookFor($f, '11:00');
    expect(sentLogs($f, 'booking.confirmed')['whatsapp'])->toBe('sent');
    $h = $this->customerHeaders($account);
    $this->getJson('/api/v1/customer/communication-consents?salon=salon-a', $h)->assertJsonPath('data.whatsapp_updates', true);

    // A webhook for an unknown number changes nothing; verification needs the token.
    signedWebhook($this, wa('UNKNOWN', ['statuses' => [['id' => $wamid, 'status' => 'failed']]]))->assertOk();
    config(['smartbarber.whatsapp.verify_token' => 'vt']);
    $this->get('/api/v1/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=vt&hub_challenge=42')->assertOk()->assertSeeText('42');
    $this->get('/api/v1/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token=no&hub_challenge=42')->assertForbidden();
});

it('sends free-form WhatsApp only inside the 24-hour window when no template is approved', function () {
    [$f, , , $wa] = hub($this);
    whatsappReady($f);
    $f->run(fn () => ConsentLedger::record($f->customer, 'whatsapp', 'all', true, 'staff'));
    $f->run(fn () => Settings::set($f->salon, 'notifications.channels', ['queue.called' => ['whatsapp']]));
    $service = app(NotificationService::class);

    $f->run(fn () => $service->notify($f->customer, 'queue.called', []));
    expect(sentLogs($f, 'queue.called'))->toBe(['whatsapp' => 'outside_24h_window']);

    $f->run(fn () => WhatsAppContact::query()->create(['customer_id' => $f->customer->id, 'wa_id' => '97455000001', 'last_inbound_at' => now()->subHours(23)]));
    $f->run(fn () => NotificationLog::query()->delete());
    $f->run(fn () => $service->notify($f->customer, 'queue.called', []));
    expect(sentLogs($f, 'queue.called'))->toBe(['whatsapp' => 'sent'])->and($wa->sent[0]['template'])->toBeNull()->and($wa->sent[0]['text'])->toContain('It’s your turn');

    $this->travel(2)->hours(); // 25 hours since they wrote
    $f->run(fn () => NotificationLog::query()->delete());
    $f->run(fn () => $service->notify($f->customer, 'queue.called', []));
    expect(sentLogs($f, 'queue.called'))->toBe(['whatsapp' => 'outside_24h_window']);
});

it('retries a failing provider and records the failure after the last try', function () {
    [$f] = hub($this);
    app()->instance(PushProvider::class, new class implements PushProvider
    {
        public function send(string $fcmToken, string $title, string $body, array $data = []): string
        {
            throw new RuntimeException('FCM 503: unavailable');
        }
    });
    $f->run(fn () => Settings::set($f->salon, 'notifications.channels', ['booking.confirmed' => ['push']]));
    Queue::fake();
    bookFor($f);
    $log = $f->run(fn () => NotificationLog::query()->where('event_key', 'booking.confirmed')->sole());
    Queue::assertPushedOn('notifications', SendNotification::class);

    $job = new SendNotification($log->id);
    expect(fn () => $f->run(fn () => $job->handle()))->toThrow(RuntimeException::class);
    expect($f->run(fn () => $log->fresh()->only(['status', 'attempts', 'error'])))->toBe(['status' => 'queued', 'attempts' => 1, 'error' => 'Push failed: FCM 503: unavailable']);
    $f->run(fn () => $job->failed(new RuntimeException('Push failed: FCM 503: unavailable')));
    $fresh = $f->run(fn () => $log->fresh());
    expect($fresh->status)->toBe('failed')->and($fresh->failed_at)->not->toBeNull();
    $f->run(fn () => $job->handle()); // a failed row is never resent
    expect($f->run(fn () => $log->fresh()->attempts))->toBe(1);
});

it('alerts the managers who approve time off, and staff read their own centre', function () {
    [$f] = hub($this);
    $f->run(fn () => app(RequestTimeOff::class)($f->barberA, CarbonImmutable::parse(F::day(10).' 00:00', 'Asia/Qatar'), CarbonImmutable::parse(F::day(11).' 00:00', 'Asia/Qatar'), TimeOffType::Annual, 'Family'));
    $rows = $f->run(fn () => InAppNotification::query()->where('event_key', 'staff.time_off_requested')->get());
    expect($rows->pluck('notifiable_id')->all())->toBe([$f->owner->id]);

    $h = $this->staffHeaders($f->owner, $f->salon);
    $this->getJson('/api/v1/staff/notifications', $h)->assertOk()->assertJsonPath('meta.unread', 1)->assertJsonPath('data.0.event', 'staff.time_off_requested');
    $this->postJson('/api/v1/staff/notifications/read-all', [], $h)->assertOk()->assertJsonPath('data.marked', 1);
    app('auth')->forgetGuards();
    $this->getJson('/api/v1/staff/notifications', $this->staffHeaders(User::query()->find($f->barberA->user_id), $f->salon))->assertOk()->assertJsonPath('meta.unread', 0);
});

it('syncs approved templates from Meta and activates the account', function () {
    [$f, , , $wa] = hub($this);
    Feature::enable($f->salon, Feature::WHATSAPP);
    $acc = $f->run(fn () => WhatsAppAccount::query()->create(['waba_id' => 'WABA1', 'phone_number_id' => 'PN1', 'display_number' => '+97444000000', 'credentials' => 'tok', 'status' => 'pending']));
    $f->run(fn () => $acc->templates()->create(['name' => 'old', 'language' => 'en', 'category' => 'utility', 'status' => 'approved', 'components' => [], 'synced_at' => now()]));
    $wa->templates = [
        ['name' => 'booking_confirmed', 'language' => 'ar', 'category' => 'utility', 'status' => 'approved', 'components' => [['type' => 'BODY', 'text' => 'مرحباً {{1}}، موعدك {{2}} الساعة {{3}}']]],
        ['name' => 'offer', 'language' => 'en', 'category' => 'marketing', 'status' => 'pending', 'components' => []],
    ];
    $f->run(fn () => (new SyncWhatsAppTemplates($acc->id))->handle($wa));
    $rows = $f->run(fn () => $acc->templates()->orderBy('name')->get());
    expect($rows->pluck('name')->all())->toBe(['booking_confirmed', 'offer'])
        ->and($rows[0]->body_params)->toBe(3)->and($rows[1]->status)->toBe('pending')
        ->and($f->run(fn () => $acc->fresh()->status))->toBe('active')
        ->and($f->run(fn () => DB::table('whatsapp_accounts')->value('credentials')))->not->toBe('tok'); // encrypted at rest
});
