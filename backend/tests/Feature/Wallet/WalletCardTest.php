<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Identity\Models\PlatformAdmin;
use App\Modules\Billing\Support\PlatformSettings;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Wallet\Actions\IssuePass;
use App\Modules\Wallet\Actions\StampVisit;
use App\Modules\Wallet\Jobs\RefreshProgramPasses;
use App\Modules\Wallet\Jobs\RefreshWalletPass;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Models\WalletRegistration;
use App\Modules\Wallet\Providers\PassKitAppleWallet;
use App\Modules\Wallet\Providers\RestGoogleWallet;
use App\Modules\Wallet\Support\CardDesign;
use App\Modules\Wallet\Support\PassView;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\WalletFixture;

function walletKey(): array
{
    return ['Idempotency-Key' => (string) Str::uuid()];
}

function walletError(callable $fn): ?ErrorCode
{
    try {
        $fn();
    } catch (AppException $e) {
        return $e->errorCode;
    }

    return null;
}

describe('card design', function () {
    it('only ever stores known keys and safe values', function () {
        $d = CardDesign::normalize([
            'background' => 'red; background:url(x)', 'text' => '#abcdef', 'icon' => '<script>', 'frame' => 'hexagon',
            'logo' => '../../.env', 'wordmark' => '<b>Gentlemen</b> Club', 'label_stamps' => ['en' => str_repeat('A', 80), 'ar' => '<i>أختام</i>'],
            'evil' => 'x',
        ]);

        expect($d['background'])->toBe('#0E0E10')->and($d['text'])->toBe('#ABCDEF')->and($d['icon'])->toBe('scissors')
            ->and($d['frame'])->toBe('circle')->and($d['logo'])->toBeNull()->and($d['wordmark'])->toBe('Gentlemen Club')
            ->and(mb_strlen($d['label_stamps']['en']))->toBe(20)->and($d['label_stamps']['ar'])->toBe('أختام')
            ->and($d)->not->toHaveKey('evil');
    });

    it('keeps a single live design per salon and refreshes installed cards when it changes', function () {
        Queue::fake();
        $f = WalletFixture::make($this);
        $second = $f->perks->punchCard(['required_count' => 8]);
        $this->actingAs($f->perks->p->owner());
        $this->put($this->salonUrl($f->perks->p->b->salon, "/wallet/programs/{$second->public_id}/design"), [
            'design' => ['preset' => 'tobacco', 'background' => '#3A2A1E', 'icon' => 'mustache'], 'terms' => ['ar' => 'ختم لكل زيارة'], 'is_active' => true,
        ])->assertRedirect();

        $designs = $f->run(fn () => WalletCardDesign::query()->orderBy('id')->get());
        expect($designs)->toHaveCount(2)
            ->and($designs[0]->is_active)->toBeFalse()
            ->and($designs[1]->is_active)->toBeTrue()
            ->and($designs[1]->design['icon'])->toBe('mustache')
            ->and($designs[1]->terms)->toBe(['ar' => 'ختم لكل زيارة']);
        Queue::assertPushed(RefreshProgramPasses::class);
    });

    it('shows the unlock offer instead of the designer when the add-on is off', function () {
        $f = WalletFixture::make($this, wallet: false);
        $this->actingAs($f->perks->p->owner());
        $this->get($this->salonUrl($f->perks->p->b->salon, '/wallet'))->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Wallet/Index')->where('locked', true)->where('offer.can_buy', true)->where('programs', []));
        $this->put($this->salonUrl($f->perks->p->b->salon, "/wallet/programs/{$f->card->public_id}/design"), ['design' => [], 'is_active' => true])->assertForbidden();
    });

    it('re-encodes an uploaded logo and serves it only to its own salon', function () {
        $f = WalletFixture::make($this);
        $b = WalletFixture::make($this, 'salon-b');
        $this->actingAs($f->perks->p->owner());
        $png = imagecreatetruecolor(40, 20);
        ob_start();
        imagepng($png);
        $file = UploadedFile::fake()->createWithContent('logo.png', (string) ob_get_clean());
        $path = $this->post($this->salonUrl($f->perks->p->b->salon, '/wallet/logo'), ['logo' => $file], ['Accept' => 'application/json'])
            ->assertOk()->json('data.path');

        expect($path)->toStartWith('wallet/'.$f->perks->p->b->salon->id.'/logo-');
        $this->get($this->salonUrl($f->perks->p->b->salon, '/wallet/logo?path='.urlencode($path)))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($b->perks->p->owner());
        $this->get($this->salonUrl($b->perks->p->b->salon, '/wallet/logo?path='.urlencode($path)))->assertNotFound();
    });
});

describe('the card reads the loyalty ledger', function () {
    it('issues one card per customer (idempotent) and shows stamps, visits and the next reward', function () {
        $f = WalletFixture::make($this);
        $f->perks->haircutSale();
        $f->perks->haircutSale();

        $first = $this->postJson('/api/v1/customer/wallet?salon=salon-a', [], $this->customerHeaders($f->account) + walletKey())->assertOk();
        $again = $this->postJson('/api/v1/customer/wallet?salon=salon-a', [], $this->customerHeaders($f->account) + walletKey())->assertOk();

        expect($first->json('data.card.id'))->toBe($again->json('data.card.id'))
            ->and($first->json('data.card.stamps'))->toBe(2)
            ->and($first->json('data.card.required'))->toBe(5)
            ->and($first->json('data.card.left'))->toBe(3)
            ->and($first->json('data.card.reward_label'))->toBe('Free Haircut')
            ->and($first->json('data.links.web'))->toContain('/w/')
            ->and($first->json('data.links.apple'))->toBeNull() // not connected by the Super Admin yet
            ->and($f->run(fn () => WalletPass::query()->count()))->toBe(1);

        $this->getJson('/api/v1/customer/wallet?salon=salon-a', $this->customerHeaders($f->account))->assertOk()
            ->assertJsonPath('data.available', true)->assertJsonPath('data.card.stamps', 2);
    });

    it('stamps a visit at the desk once per day, through the same ledger, and issues the reward on a full card', function () {
        $f = WalletFixture::make($this);
        $pass = $f->pass();
        foreach (range(1, 4) as $i) {
            $f->perks->haircutSale();
        }
        $receptionist = $this->memberOf($f->perks->p->b->salon, P::RECEPTIONIST, [$f->perks->p->b->branch]);
        $this->actingAs($receptionist);
        $scan = $this->postJson($this->salonUrl($f->perks->p->b->salon, '/wallet/scan'), ['code' => strtolower($pass->formattedCode())])->assertOk();
        expect($scan->json('data.stamps'))->toBe(4);

        // Already stamped today by a sale: a hand stamp is refused.
        $this->postJson($this->salonUrl($f->perks->p->b->salon, "/wallet/passes/{$pass->public_id}/stamp"), [], walletKey())
            ->assertStatus(409)->assertJsonPath('code', 'WALLET_ALREADY_STAMPED');

        $this->travel(1)->days();
        $stamped = $this->postJson($this->salonUrl($f->perks->p->b->salon, "/wallet/passes/{$pass->public_id}/stamp"), [], walletKey())->assertOk();
        expect($stamped->json('data.stamps'))->toBe(0)
            ->and($stamped->json('data.reward_ready'))->toBeTrue()
            ->and($f->run(fn () => LoyaltyReward::query()->where('status', 'available')->count()))->toBe(1)
            ->and($f->run(fn () => (int) LoyaltyTransaction::query()->sum('punches')))->toBe(0); // 5 earned − 5 for the reward

        expect(walletError(fn () => $f->run(fn () => app(StampVisit::class)($pass->refresh(), $receptionist))))->toBe(ErrorCode::WalletAlreadyStamped);
    });

    it('does not let a barber-less role or another salon stamp the card', function () {
        $a = WalletFixture::make($this);
        $b = WalletFixture::make($this, 'salon-b');
        $pass = $a->pass();
        $accountant = $this->memberOf($a->perks->p->b->salon, P::ACCOUNTANT);
        $this->actingAs($accountant)->postJson($this->salonUrl($a->perks->p->b->salon, '/wallet/scan'), ['code' => $pass->desk_code])->assertForbidden();

        // Salon B's staff: the card is simply not there.
        $this->actingAs($b->perks->p->owner());
        $this->postJson($this->salonUrl($b->perks->p->b->salon, '/wallet/scan'), ['code' => $pass->desk_code])->assertNotFound();
        $this->postJson($this->salonUrl($b->perks->p->b->salon, "/wallet/passes/{$pass->public_id}/stamp"), [], walletKey())->assertNotFound();
        $this->postJson('/api/v1/staff/wallet/scan', ['code' => $pass->url()], $this->staffHeaders($b->perks->p->owner(), $b->perks->p->b->salon))->assertNotFound();
        $this->put($this->salonUrl($b->perks->p->b->salon, "/wallet/programs/{$a->card->public_id}/design"), ['design' => [], 'is_active' => true])->assertNotFound();
        expect($a->run(fn () => LoyaltyTransaction::query()->where('reason', 'desk_scan')->count()))->toBe(0);
    });

    it('lets the staff app scan the QR (card URL) and stamp with an idempotency key', function () {
        $f = WalletFixture::make($this);
        $pass = $f->pass();
        $barber = $this->memberOf($f->perks->p->b->salon, P::BARBER, [$f->perks->p->b->branch]);
        $headers = $this->staffHeaders($barber, $f->perks->p->b->salon);

        $this->postJson('/api/v1/staff/wallet/scan', ['code' => $pass->url()], $headers)->assertOk()->assertJsonPath('data.id', $pass->public_id);
        $key = walletKey();
        $this->postJson("/api/v1/staff/wallet/passes/{$pass->public_id}/stamp", [], $headers + $key)->assertOk()->assertJsonPath('data.stamps', 1);
        $this->postJson("/api/v1/staff/wallet/passes/{$pass->public_id}/stamp", [], $headers + $key)->assertOk()->assertJsonPath('data.stamps', 1); // replay
        expect($f->run(fn () => LoyaltyTransaction::query()->where('reason', 'desk_scan')->count()))->toBe(1);
    });
});

describe('public web card', function () {
    it('renders the live card for any phone, in both languages, and hides unknown or locked cards', function () {
        $f = WalletFixture::make($this);
        $pass = $f->pass();
        $f->perks->haircutSale();

        $this->get('http://'.config('smartbarber.domain').'/w/'.$pass->token.'?lang=en')->assertOk()
            ->assertSee('1/5')->assertSee($pass->formattedCode())->assertSee('dir="ltr"', false)->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('http://'.config('smartbarber.domain').'/w/'.$pass->token.'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('مكافأتك');
        $this->get('http://'.config('smartbarber.domain').'/w/'.$pass->token.'/strip.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('http://'.config('smartbarber.domain').'/w/'.Str::random(40))->assertNotFound();
        $this->get('http://'.config('smartbarber.domain').'/w/'.$pass->token.'/pass.pkpass')->assertNotFound(); // Apple not connected

        Feature::disable($f->perks->p->b->salon, Feature::WALLET_CARDS);
        $this->get('http://'.config('smartbarber.domain').'/w/'.$pass->token)->assertNotFound();
    });
});

describe('Apple Wallet', function () {
    it('builds a signed .pkpass whose manifest matches its files', function () {
        $f = WalletFixture::make($this);
        WalletFixture::appleSettings();
        $pass = $f->pass();
        $f->perks->haircutSale();

        $response = $this->get('http://'.config('smartbarber.domain').'/w/'.$pass->token.'/pass.pkpass')->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.apple.pkpass');
        $zipPath = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($zipPath, $response->getContent());
        $zip = new ZipArchive;
        $zip->open($zipPath);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $json = json_decode((string) $zip->getFromName('pass.json'), true);

        foreach ($manifest as $name => $sha1) {
            expect(sha1((string) $zip->getFromName($name)))->toBe($sha1);
        }
        expect($zip->getFromName('signature'))->not->toBeFalse()
            ->and($json['serialNumber'])->toBe($pass->serial)
            ->and($json['passTypeIdentifier'])->toBe('pass.app.smartbarber.card')
            ->and($json['webServiceURL'])->toEndWith('/api/v1/wallet')
            ->and($json['storeCard']['headerFields'][0]['value'])->toBe('1/5')
            ->and($json['barcodes'][0]['altText'])->toBe($pass->formattedCode());
        $zip->close();
        unlink($zipPath);
        expect($f->run(fn () => $pass->refresh()->apple_added_at))->not->toBeNull();
        expect(app(PassKitAppleWallet::class)->check()['ok'])->toBeTrue();
    });

    it('serves the PassKit web service only to the pass holder', function () {
        $f = WalletFixture::make($this);
        WalletFixture::appleSettings();
        $pass = $f->pass();
        $base = '/api/v1/wallet/v1/devices/device-1/registrations/pass.app.smartbarber.card/'.$pass->serial;
        $auth = ['Authorization' => 'ApplePass '.$pass->auth_token];

        $this->postJson($base, ['pushToken' => 'tok-1'], ['Authorization' => 'ApplePass wrong'])->assertUnauthorized();
        $this->postJson($base, ['pushToken' => 'tok-1'], $auth)->assertCreated();
        $this->postJson($base, ['pushToken' => 'tok-2'], $auth)->assertOk();
        expect($f->run(fn () => WalletRegistration::query()->sole()->push_token))->toBe('tok-2');

        $this->getJson('/api/v1/wallet/v1/devices/device-1/registrations/pass.app.smartbarber.card')->assertOk()->assertJsonPath('serialNumbers.0', $pass->serial);
        $this->get('/api/v1/wallet/v1/passes/pass.app.smartbarber.card/'.$pass->serial, $auth)->assertOk()->assertHeader('Content-Type', 'application/vnd.apple.pkpass');
        $this->get('/api/v1/wallet/v1/passes/pass.app.smartbarber.card/'.$pass->serial)->assertUnauthorized();
        $this->get('/api/v1/wallet/v1/passes/pass.other/'.$pass->serial, $auth)->assertNotFound();

        $this->deleteJson($base, [], $auth)->assertOk();
        expect($f->run(fn () => WalletRegistration::query()->count()))->toBe(0);
    });

    it('refreshes installed cards after a stamp: one job per burst, empty APNs push, stale tokens dropped', function () {
        $f = WalletFixture::make($this);
        WalletFixture::appleSettings();
        $pass = $f->pass();
        $this->postJson('/api/v1/wallet/v1/devices/d1/registrations/pass.app.smartbarber.card/'.$pass->serial, ['pushToken' => 'good'], ['Authorization' => 'ApplePass '.$pass->auth_token]);
        $this->postJson('/api/v1/wallet/v1/devices/d2/registrations/pass.app.smartbarber.card/'.$pass->serial, ['pushToken' => 'gone'], ['Authorization' => 'ApplePass '.$pass->auth_token]);

        Queue::fake();
        $f->perks->haircutSale();
        Queue::assertPushed(RefreshWalletPass::class, fn (RefreshWalletPass $job) => $job->passId === $pass->id);

        Http::fake([
            'api.push.apple.com/3/device/good' => Http::response('', 200),
            'api.push.apple.com/3/device/gone' => Http::response(['reason' => 'Unregistered'], 410),
        ]);
        (new RefreshWalletPass($pass->salon_id, $pass->id))->handle(app(PassKitAppleWallet::class), app(RestGoogleWallet::class));

        Http::assertSent(fn ($r) => str_contains($r->url(), '/3/device/good') && $r->header('apns-topic')[0] === 'pass.app.smartbarber.card' && $r->body() === '{}');
        expect($f->run(fn () => $pass->refresh()->version))->toBe(2)
            ->and($f->run(fn () => WalletRegistration::query()->pluck('push_token')->all()))->toBe(['good']);
    });
});

describe('Google Wallet', function () {
    it('signs a save link with the class and the object, and PATCHes the object on change', function () {
        $f = WalletFixture::make($this);
        WalletFixture::googleSettings();
        $pass = $f->pass();

        $redirect = $this->get('http://'.config('smartbarber.domain').'/w/'.$pass->token.'/google')->assertRedirect();
        $jwt = Str::after((string) $redirect->headers->get('Location'), 'https://pay.google.com/gp/v/save/');
        $claims = json_decode(base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/')), true);
        expect($claims['typ'])->toBe('savetowallet')
            ->and($claims['payload']['loyaltyObjects'][0]['loyaltyPoints']['balance']['string'])->toBe('0/5')
            ->and($claims['payload']['loyaltyClasses'][0]['id'])->toStartWith('3388000000012345678.sb_s');

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'at-1', 'expires_in' => 3600]),
            'walletobjects.googleapis.com/*' => Http::response(['id' => 'x']),
        ]);
        $pass = $f->run(fn () => $pass->refresh());
        (new RefreshWalletPass($pass->salon_id, $pass->id))->handle(app(PassKitAppleWallet::class), app(RestGoogleWallet::class));
        Http::assertSent(fn ($r) => $r->method() === 'PATCH' && str_contains($r->url(), '/loyaltyObject/') && $r->hasHeader('Authorization', 'Bearer at-1'));
    });
});

describe('Super Admin wallet settings', function () {
    it('never sends a secret back to the browser and validates what it stores', function () {
        WalletFixture::googleSettings();
        $admin = PlatformAdminForWallet::make($this);
        $this->actingAs($admin, 'platform');
        $this->get($this->adminUrl('/wallet'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Platform/Wallet')
            ->where('google.has_key', true)->where('google.client_email', 'wallet@sb.iam.gserviceaccount.com')->missing('google.private_key'))
            ->assertDontSee('PRIVATE KEY');

        $this->put($this->adminUrl('/wallet/google'), ['enabled' => true, 'issuer_id' => '123', 'service_account' => '{"client_email":"x"}'])->assertSessionHasErrors('service_account');
        $this->put($this->adminUrl('/wallet/nearby'), ['max_radius_m' => 20000, 'max_per_day' => 1, 'max_per_week' => 3, 'min_gap_hours' => 24])->assertSessionHasErrors('max_radius_m');
        $this->put($this->adminUrl('/wallet/nearby'), ['max_radius_m' => 3000, 'max_per_day' => 2, 'max_per_week' => 4, 'min_gap_hours' => 12])->assertRedirect();
        expect(PlatformSettings::get('nearby.max_radius_m'))->toBe(3000);
    });

    it('keeps salon staff out of the console', function () {
        $f = WalletFixture::make($this);
        $this->actingAs($f->perks->p->owner());
        $this->get($this->adminUrl('/wallet'))->assertRedirect();
    });
});

it('presents everything from the ledger caches (no counting on the client)', function () {
    $f = WalletFixture::make($this);
    $pass = $f->pass();
    $f->perks->haircutSale();
    $view = $f->run(fn () => PassView::for($pass, 'ar')->toArray());

    expect($view['stamps'])->toBe(1)->and($view['visits'])->toBeInt()->and($view['locale'])->toBe('ar')
        ->and($view['reward_label'])->toBe('قص مجانًا')->and($view['design']['icon'])->toBe('razor');
});

it('refuses a card when the salon has not switched one on', function () {
    $f = WalletFixture::make($this);
    $f->run(fn () => WalletCardDesign::query()->update(['is_active' => false]));
    expect(walletError(fn () => $f->run(fn () => app(IssuePass::class)($f->perks->p->b->customer))))->toBe(ErrorCode::WalletNotAvailable);
    $this->getJson('/api/v1/customer/wallet?salon=salon-a', $this->customerHeaders($f->account))->assertOk()->assertJsonPath('data.available', false);
});

final class PlatformAdminForWallet
{
    public static function make(object $test): PlatformAdmin
    {
        $admin = PlatformAdmin::factory()->create();
        $test->enableTwoFactor($admin);

        return $admin;
    }
}
