<?php

use App\Core\Audit\AuditLog;
use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Contracts\PushProvider;
use App\Core\Contracts\WhatsAppProvider;
use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\Device;
use App\Core\Identity\Models\User;
use App\Core\Providers\Fakes\FakeWhatsAppProvider;
use App\Core\Providers\Fakes\LogPushProvider;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Customer\Models\Customer;
use App\Modules\Marketing\Actions\DispatchCampaigns;
use App\Modules\Marketing\Actions\RunAutomationRules;
use App\Modules\Marketing\Jobs\SendCampaignBatch;
use App\Modules\Marketing\Models\AutomationRule;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Marketing\Models\OfferCode;
use App\Modules\Marketing\Models\OfferCodeRedemption;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Support\ConsentLedger;
use App\Modules\Pos\Actions\CompletePosOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Tests\Support\BookingFixture as F;
use Tests\Support\PosFixture;

/**
 * Customers: Ali (app, offers on, a phone; 3 visits, last 60 days ago, spent QAR 300),
 * Badr (app, offers OFF; 1 visit 10 days ago), Saad (no app; whatsapp marketing opt-in; 8 visits).
 */
function market(object $test): array
{
    $test->travelTo(CarbonImmutable::parse('2027-03-10 12:00', 'Asia/Qatar'));
    $f = F::make($test);
    Feature::enable($f->salon, Feature::MARKETING);
    $push = new LogPushProvider;
    app()->instance(PushProvider::class, $push);
    $wa = new FakeWhatsAppProvider;
    app()->instance(WhatsAppProvider::class, $wa);
    $people = $f->run(function () {
        $mk = function (string $name, string $phone, ?bool $offers, int $visits, int $daysAgo, int $spent, string $locale = 'en') {
            $account = $offers === null ? null : CustomerAccount::query()->forceCreate(['phone' => $phone, 'name' => $name, 'locale' => $locale, 'notification_preferences' => ['offers' => $offers]]);
            $c = Customer::query()->create(['name' => $name, 'phone' => $phone, 'locale' => $locale]);
            $c->forceFill(['customer_account_id' => $account?->id, 'visits_count' => $visits, 'last_visit_at' => now()->subDays($daysAgo), 'total_spent_amount' => $spent])->save();
            if ($account !== null) {
                Device::query()->forceCreate(['owner_type' => 'customer_account', 'owner_id' => $account->id, 'app' => 'customer', 'platform' => 'ios', 'fcm_token' => 'tok-'.$name, 'locale' => $locale]);
            }

            return $c;
        };

        return [
            'ali' => $mk('Ali', '+97455100001', true, 3, 60, 30000),
            'badr' => $mk('Badr', '+97455100002', false, 1, 10, 6000),
            'saad' => $mk('سعد', '+97455100003', null, 8, 50, 90000, 'ar'),
        ];
    });
    $f->run(fn () => $f->customer->forceFill(['last_visit_at' => null, 'locale' => 'en'])->save()); // the fixture's own customer never visited

    return [$f, $people, $push, $wa];
}

function inactive(int $days): array
{
    return ['match' => 'all', 'rules' => [['field' => 'inactive_days', 'op' => 'gte', 'value' => $days]]];
}

function draft(F $f, User $by, array $extra = []): Campaign
{
    return $f->run(fn () => Campaign::query()->forceCreate($extra + [
        'name' => 'We miss you',
        'channel' => 'push',
        'content' => ['ar' => ['title' => 'اشتقنا لك {{name}}', 'body' => 'استخدم {{offer_code}}'], 'en' => ['title' => 'We miss you, {{name}}', 'body' => 'Use {{offer_code}} at {{salon_name}}']],
        'rules' => inactive(45),
        'status' => Campaign::DRAFT,
        'created_by' => $by->id,
        'frequency_cap_days' => 7,
    ]));
}

function dispatchNow(F $f): void
{
    $f->run(fn () => app(DispatchCampaigns::class)($f->salon));
}

it('builds segments from visit facts and counts who each channel can reach', function () {
    [$f, $p] = market($this);
    $this->actingAs($f->owner, 'web');
    $url = $this->salonUrl($f->salon, '/marketing/segments/preview');

    $this->postJson($url, ['rules' => inactive(45)])->assertOk()->assertJsonPath('data.count', 2)
        ->assertJsonPath('data.reachable.push', 1) // Ali only: Badr turned offers off, Saad has no app
        ->assertJsonPath('data.reachable.whatsapp', 0);
    $f->run(fn () => ConsentLedger::record($p['saad'], 'whatsapp', 'marketing', true, 'staff'));
    $this->postJson($url, ['rules' => inactive(45)])->assertJsonPath('data.reachable.whatsapp', 1);
    $f->run(fn () => ConsentLedger::record($p['saad'], 'whatsapp', 'all', false, 'keyword')); // STOP beats the marketing opt-in
    $this->postJson($url, ['rules' => inactive(45)])->assertJsonPath('data.reachable.whatsapp', 0);

    $this->postJson($url, ['rules' => ['match' => 'all', 'rules' => [['field' => 'visit_count', 'op' => 'gte', 'value' => 3], ['field' => 'total_spent', 'op' => 'gte', 'value' => 50000]]]])->assertJsonPath('data.count', 1);
    $this->postJson($url, ['rules' => ['match' => 'any', 'rules' => [['field' => 'last_visit_days', 'op' => 'lte', 'value' => 14], ['field' => 'locale', 'op' => 'eq', 'value' => 'ar']]]])->assertJsonPath('data.count', 2);
    $f->run(fn () => $p['badr']->forceFill(['birthday' => '1990-03-15', 'tags' => ['vip']])->save());
    $this->postJson($url, ['rules' => ['match' => 'all', 'rules' => [['field' => 'birthday_within_days', 'op' => 'lte', 'value' => 7], ['field' => 'tag', 'op' => 'eq', 'value' => 'vip']]]])->assertJsonPath('data.count', 1);
    $this->postJson($url, ['rules' => ['match' => 'all', 'rules' => [['field' => 'drop table', 'op' => 'eq', 'value' => 1]]]])->assertUnprocessable();
});

it('sends nothing until someone with campaign.approve approves — not the author', function () {
    [$f, , $push] = market($this);
    $marketer = $this->memberOf($f->salon, P::MARKETING_MANAGER);
    $gm = $this->memberOf($f->salon, P::GENERAL_MANAGER);
    foreach ([$marketer, $gm] as $u) {
        $this->enableTwoFactor($u);
    }
    $c = draft($f, $marketer);
    $url = fn (string $a) => $this->salonUrl($f->salon, "/marketing/campaigns/{$c->public_id}/{$a}");

    $this->actingAs($marketer, 'web')->postJson($url('submit'))->assertOk()->assertJsonPath('data.status', 'pending_approval');
    dispatchNow($f);
    expect($push->sent)->toBe([]);
    $this->postJson($url('approve'))->assertForbidden(); // a marketing manager can't approve
    $this->actingAs($gm, 'web')->postJson($url('reject'), ['reason' => 'Wording'])->assertOk()->assertJsonPath('data.status', 'draft');
    $this->actingAs($marketer, 'web')->postJson($url('submit'))->assertOk();

    $own = draft($f, $gm);
    $this->actingAs($gm, 'web')->postJson($this->salonUrl($f->salon, "/marketing/campaigns/{$own->public_id}/submit"))->assertOk();
    $this->postJson($this->salonUrl($f->salon, "/marketing/campaigns/{$own->public_id}/approve"))->assertForbidden()->assertJsonPath('code', 'CAMPAIGN_SELF_APPROVAL');

    $this->actingAs($gm, 'web')->postJson($url('approve'))->assertOk()->assertJsonPath('data.status', 'approved')->assertJsonPath('data.approved_by', $gm->name);
    dispatchNow($f);
    expect($f->run(fn () => $c->fresh()->status))->toBe('sent')
        ->and($push->sent)->toHaveCount(1)->and($push->sent[0]['title'])->toBe('We miss you, Ali')
        ->and($f->run(fn () => CampaignRecipient::query()->where('campaign_id', $c->id)->pluck('reason', 'status')->all()))->toBe(['sent' => null, 'suppressed' => 'no_app']);
    expect($f->run(fn () => AuditLog::query()->where('event', 'campaign.approved')->count()))->toBe(1);
});

it('caps how often a customer gets marketing, across campaigns', function () {
    [$f, , $push] = market($this);
    $first = draft($f, $f->owner, ['status' => Campaign::APPROVED, 'approved_by' => $f->owner->id]);
    dispatchNow($f);
    $second = draft($f, $f->owner, ['name' => 'Second', 'status' => Campaign::APPROVED, 'approved_by' => $f->owner->id]);
    dispatchNow($f);
    // Ali got the first one, so is capped; Saad was never reached (no app), so isn't.
    expect($f->run(fn () => CampaignRecipient::query()->where('campaign_id', $second->id)->where('status', 'capped')->count()))->toBe(1)
        ->and($push->sent)->toHaveCount(1);

    $this->travel(8)->days();
    $third = draft($f, $f->owner, ['name' => 'Third', 'status' => Campaign::APPROVED, 'approved_by' => $f->owner->id]);
    dispatchNow($f);
    expect($f->run(fn () => CampaignRecipient::query()->where('campaign_id', $third->id)->where('status', 'sent')->count()))->toBe(1)
        ->and($push->sent)->toHaveCount(2);
});

it('needs a marketing opt-in for WhatsApp, honours STOP, and reports delivery, clicks and bookings', function () {
    [$f, $p, , $wa] = market($this);
    Feature::enable($f->salon, Feature::WHATSAPP);
    config(['smartbarber.whatsapp.app_secret' => 'app-secret']);
    $f->run(function () use ($p) {
        $acc = WhatsAppAccount::query()->create(['waba_id' => 'W', 'phone_number_id' => 'PN1', 'display_number' => '+974', 'credentials' => 't', 'status' => 'active']);
        foreach (['ar', 'en'] as $l) {
            $acc->templates()->create(['name' => 'winback', 'language' => $l, 'category' => 'marketing', 'status' => 'approved', 'components' => [], 'body_params' => 2, 'synced_at' => now()]);
        }
        ConsentLedger::record($p['ali'], 'whatsapp', 'all', true, 'app'); // updates only — not marketing
        ConsentLedger::record($p['saad'], 'whatsapp', 'marketing', true, 'staff');
    });
    $c = draft($f, $f->owner, ['channel' => 'whatsapp', 'whatsapp_template' => 'winback', 'whatsapp_params' => ['name', 'offer_code'], 'status' => Campaign::APPROVED, 'approved_by' => $f->owner->id]);
    dispatchNow($f);

    $r = $f->run(fn () => CampaignRecipient::query()->where('campaign_id', $c->id)->get()->keyBy('customer_id'));
    expect($r[$p['ali']->id]->reason)->toBe('no_consent')->and($r[$p['saad']->id]->status)->toBe('sent')
        ->and($wa->sent)->toHaveCount(1)->and($wa->sent[0])->toMatchArray(['template' => 'winback', 'language' => 'ar', 'to' => '97455100003'])
        ->and($wa->sent[0]['parameters'][0])->toBe("\u{2068}سعد\u{2069}");

    // Delivery and read from the signed webhook, a click on the tracked link, and a booking.
    $wamid = $f->run(fn () => NotificationLog::query()->where('campaign_id', $c->id)->where('status', 'sent')->sole()->provider_message_id);
    foreach (['delivered', 'read'] as $s) {
        $raw = json_encode(['entry' => [['changes' => [['value' => ['metadata' => ['phone_number_id' => 'PN1'], 'statuses' => [['id' => $wamid, 'status' => $s, 'timestamp' => (string) now()->timestamp]]]]]]]]);
        $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, 'app-secret')], $raw)->assertOk();
    }
    $this->get('http://'.config('smartbarber.domain').'/c/'.$r[$p['saad']->id]->token)->assertRedirect('smartbarber://salon/salon-a');
    $f->run(fn () => app(CreateBooking::class)($f->branch, $p['saad'], $f->haircut(), CarbonImmutable::parse('2027-03-14 15:00', 'Asia/Qatar'), BookingSource::Phone, $f->barberA, $f->owner));

    $this->actingAs($f->owner, 'web');
    $this->getJson($this->salonUrl($f->salon, "/marketing/campaigns/{$c->public_id}/report"))->assertOk()
        ->assertJsonPath('data.total.recipients', 2)->assertJsonPath('data.total.sent', 1)->assertJsonPath('data.total.delivered', 1)
        ->assertJsonPath('data.total.read', 1)->assertJsonPath('data.total.clicked', 1)->assertJsonPath('data.total.bookings', 1)
        ->assertJsonPath('data.total.suppressed', 1)->assertJsonPath('data.reasons.no_consent', 1);

    // STOP: nothing more on WhatsApp, marketing or not.
    $f->run(fn () => ConsentLedger::record($p['saad'], 'whatsapp', 'all', false, 'keyword'));
    $this->travel(8)->days();
    $again = draft($f, $f->owner, ['name' => 'Again', 'channel' => 'whatsapp', 'whatsapp_template' => 'winback', 'status' => Campaign::APPROVED, 'approved_by' => $f->owner->id]);
    dispatchNow($f);
    expect($f->run(fn () => CampaignRecipient::query()->where('campaign_id', $again->id)->where('customer_id', $p['saad']->id)->value('reason')))->toBe('opted_out');
});

it('splits an A/B test and fills each customer’s name and the offer code in their language', function () {
    [$f, $p, $push] = market($this);
    $f->run(function () use ($p) {
        $acc = CustomerAccount::query()->forceCreate(['phone' => '+97455100009', 'name' => 'Hamad', 'locale' => 'ar', 'notification_preferences' => ['offers' => true]]);
        Device::query()->forceCreate(['owner_type' => 'customer_account', 'owner_id' => $acc->id, 'app' => 'customer', 'platform' => 'ios', 'fcm_token' => 'tok-ham', 'locale' => 'ar']);
        $p['saad']->forceFill(['customer_account_id' => $acc->id])->save();
    });
    $offer = $f->run(fn () => OfferCode::query()->create(['code' => 'BACK20', 'calc' => 'percent', 'value' => 2000, 'per_customer_limit' => 1]));
    $c = draft($f, $f->owner, ['offer_code_id' => $offer->id, 'variant_b' => ['ar' => ['title' => 'عرض {{name}}', 'body' => 'خصم {{offer_code}}'], 'en' => ['title' => 'Offer for {{name}}', 'body' => '{{offer_code}} inside']], 'status' => Campaign::APPROVED, 'approved_by' => $f->owner->id]);
    dispatchNow($f);
    $variants = $f->run(fn () => CampaignRecipient::query()->where('campaign_id', $c->id)->where('status', 'sent')->pluck('variant', 'customer_id'));
    expect($variants)->toHaveCount(2);
    $saad = collect($push->sent)->firstWhere('token', 'tok-ham');
    $expected = $variants[$p['saad']->id] === 'A' ? 'اشتقنا لك '."\u{2068}سعد\u{2069}" : 'عرض '."\u{2068}سعد\u{2069}";
    expect($saad['title'])->toBe($expected)->and($saad['body'])->toContain('BACK20');
    $ali = collect($push->sent)->firstWhere('token', 'tok-Ali');
    expect($ali['body'])->toContain('BACK20');
});

it('sends in throttled batches', function () {
    [$f] = market($this);
    $f->run(function () {
        foreach (range(1, 5) as $i) {
            Customer::query()->create(['name' => "C{$i}", 'phone' => '+9745520000'.$i])->forceFill(['last_visit_at' => now()->subDays(90)])->save();
        }
        Settings::set(Tenancy::current(), 'marketing.batch_size', 3);
    });
    Queue::fake();
    $c = draft($f, $f->owner, ['status' => Campaign::APPROVED, 'approved_by' => $f->owner->id]);
    dispatchNow($f);
    Queue::assertPushed(SendCampaignBatch::class, 3); // 7 recipients in batches of 3
    expect($f->run(fn () => $c->fresh()->status))->toBe('sending');
});

it('redeems offer codes at the till within their limits', function () {
    $pf = PosFixture::make($this);
    Feature::enable($pf->b->salon, Feature::MARKETING);
    $offer = $pf->run(fn () => OfferCode::query()->create(['code' => 'WELCOME', 'calc' => 'fixed', 'value' => 1000, 'max_uses' => 1, 'per_customer_limit' => 1]));
    $this->actingAs($pf->owner(), 'web');
    $order = $pf->haircutOrder();
    $apply = fn ($o, string $code) => $this->postJson($this->salonUrl($pf->b->salon, "/pos/orders/{$o->public_id}/offer-code"), ['code' => $code]);

    $apply($order, 'NOPE')->assertStatus(422)->assertJsonPath('code', 'OFFER_CODE_INVALID');
    $apply($order, 'welcome')->assertOk()->assertJsonPath('data.totals.discount.amount', 1000);
    $apply($order, 'WELCOME')->assertStatus(422); // one code per sale
    $other = $pf->haircutOrder();
    $apply($other, 'WELCOME')->assertStatus(409)->assertJsonPath('code', 'OFFER_CODE_USED_UP'); // held by the open sale

    $pf->openShift();
    $pf->run(fn () => app(CompletePosOrder::class)($order->refresh(), $pf->owner(), [['method' => 'cash', 'amount' => 5000, 'tendered' => 5000]]));
    expect($pf->run(fn () => OfferCodeRedemption::query()->sole()->only(['offer_code_id', 'amount'])))->toBe(['offer_code_id' => $offer->id, 'amount' => 1000]);
    $apply($other, 'WELCOME')->assertStatus(409);
});

it('runs an approved reactivation rule once a day, skipping people it reached recently', function () {
    [$f, , $push] = market($this);
    $marketer = $this->memberOf($f->salon, P::MARKETING_MANAGER);
    $this->enableTwoFactor($marketer);
    $this->actingAs($marketer, 'web');
    $body = ['name' => 'Win back', 'inactive_days' => 45, 'repeat_days' => 30, 'channel' => 'push', 'is_active' => true,
        'content' => ['ar' => ['title' => 'اشتقنا لك', 'body' => 'احجز الآن'], 'en' => ['title' => 'We miss you', 'body' => 'Book now']]];
    $rule = $this->postJson($this->salonUrl($f->salon, '/marketing/automations'), $body)->assertCreated()->json('data.id');
    expect($f->run(fn () => app(RunAutomationRules::class)()))->toBe(0); // not approved yet
    $this->postJson($this->salonUrl($f->salon, "/marketing/automations/{$rule}/approve"))->assertForbidden();
    $this->actingAs($f->owner, 'web')->postJson($this->salonUrl($f->salon, "/marketing/automations/{$rule}/approve"))->assertOk()->assertJsonPath('data.approved', true);

    expect($f->run(fn () => app(RunAutomationRules::class)()))->toBe(1)
        ->and($f->run(fn () => app(RunAutomationRules::class)()))->toBe(0); // once a day
    dispatchNow($f);
    expect($push->sent)->toHaveCount(1);

    $this->travel(10)->days(); // past the 7-day cap, within the rule's 30 days
    expect($f->run(fn () => app(RunAutomationRules::class)()))->toBe(1);
    dispatchNow($f);
    expect($push->sent)->toHaveCount(1)
        ->and($f->run(fn () => CampaignRecipient::query()->where('status', 'capped')->count()))->toBeGreaterThanOrEqual(1);

    // Editing the rule clears its approval.
    $this->actingAs($marketer, 'web')->putJson($this->salonUrl($f->salon, "/marketing/automations/{$rule}"), $body)->assertOk()->assertJsonPath('data.approved', false);
    expect($f->run(fn () => AutomationRule::query()->sole()->approved_by))->toBeNull();
});
