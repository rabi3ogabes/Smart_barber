<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Features\Feature;
use App\Core\Identity\Models\CustomerAccount;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Pos\Models\PosOrder;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\PerksFixture;

function perkKey(): array
{
    return ['Idempotency-Key' => (string) Str::uuid()];
}

describe('feature gating and permissions', function () {
    it('refuses every loyalty and membership route while the feature is off', function () {
        $f = PerksFixture::make($this, loyalty: false, membership: false);
        $order = $f->p->haircutOrder();
        $this->actingAs($f->p->owner());

        $this->getJson($this->salonUrl($f->p->b->salon, '/loyalty'))->assertForbidden()->assertJsonPath('code', 'FEATURE_NOT_AVAILABLE');
        $this->getJson($this->salonUrl($f->p->b->salon, '/memberships'))->assertForbidden()->assertJsonPath('code', 'FEATURE_NOT_AVAILABLE');
        app('auth')->forgetGuards();
        $this->getJson("/api/v1/staff/pos/orders/{$order->public_id}/loyalty", $this->staffHeaders($f->p->owner(), $f->p->b->salon))->assertForbidden();
    });

    it('renders the pages for an owner and keeps a barber out of program and plan management', function () {
        $f = PerksFixture::make($this);
        $f->punchCard();
        $f->plan();
        $f->haircutSale();
        $this->actingAs($f->p->owner());
        $this->get($this->salonUrl($f->p->b->salon, '/loyalty'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Loyalty/Index')
            ->has('programs', 1)->where('programs.0.locked', true)->where('stats.members', 1)->where('can.adjust', true));
        $this->get($this->salonUrl($f->p->b->salon, '/memberships'))->assertOk()->assertInertia(fn (Assert $p) => $p->component('Memberships/Index')
            ->has('plans', 1)->where('can.manage', true));

        app('auth')->forgetGuards();
        $barber = $this->memberOf($f->p->b->salon, P::BARBER, [$f->p->b->branch]);
        $this->actingAs($barber);
        $this->postJson($this->salonUrl($f->p->b->salon, '/loyalty/programs'), ['type' => 'points'])->assertForbidden();
        $this->postJson($this->salonUrl($f->p->b->salon, '/membership-plans'), [])->assertForbidden();
    });

    it('needs loyalty.adjust and a reason to adjust a balance', function () {
        $f = PerksFixture::make($this);
        $card = $f->punchCard();
        $url = $this->salonUrl($f->p->b->salon, "/loyalty/customers/{$f->p->b->customer->public_id}/adjust");
        $receptionist = $this->memberOf($f->p->b->salon, P::RECEPTIONIST, [$f->p->b->branch]);
        $this->actingAs($receptionist)->postJson($url, ['program' => $card->public_id, 'punches' => 2, 'reason' => 'Paper card'], perkKey())->assertForbidden();

        app('auth')->forgetGuards();
        $this->actingAs($f->p->owner());
        $this->postJson($url, ['program' => $card->public_id, 'punches' => 2], perkKey())->assertUnprocessable();
        $this->postJson($url, ['program' => $card->public_id, 'punches' => 2, 'reason' => 'Paper card'], perkKey())->assertCreated()->assertJsonPath('data.type', 'adjust');
        $this->getJson($this->salonUrl($f->p->b->salon, "/loyalty/customers/{$f->p->b->customer->public_id}"))->assertOk()->assertJsonPath('data.programs.0.punches', 2);
    });
});

describe('the till', function () {
    it('redeems points once through the staff API, replaying a retried request', function () {
        $f = PerksFixture::make($this);
        $points = $f->pointsProgram();
        $f->pay($f->p->order([[ItemType::Product, $f->p->wax->public_id, 2]])); // 90 points
        $order = $f->p->haircutOrder();
        $h = $this->staffHeaders($f->p->owner(), $f->p->b->salon);

        $this->getJson("/api/v1/staff/pos/orders/{$order->public_id}/loyalty", $h)->assertOk()->assertJsonPath('data.0.points', 90)->assertJsonPath('data.0.can_redeem', true);
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/loyalty/points", ['points' => 50], $h)->assertStatus(428);
        $key = perkKey();
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/loyalty/points", ['points' => 50], $h + $key)->assertOk()->assertJsonPath('data.totals.total.amount', 5500);
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/loyalty/points", ['points' => 50], $h + $key)->assertOk();

        expect($f->p->run(fn () => LoyaltyAccount::query()->where('program_id', $points->id)->sole()->points_balance))->toBe(40)
            ->and($f->p->run(fn () => LoyaltyTransaction::query()->where('type', 'redeem')->count()))->toBe(1);
    });

    it('applies a membership at the till and reports a limit that kept a line from being free', function () {
        $f = PerksFixture::make($this);
        $f->member($f->plan());
        $h = $this->staffHeaders($f->p->owner(), $f->p->b->salon);
        $order = $f->p->haircutOrder();
        $this->getJson("/api/v1/staff/pos/orders/{$order->public_id}/membership", $h)->assertOk()->assertJsonPath('data.memberships.0.services.0.allowance', 2);
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/membership/apply", [], $h + perkKey())->assertOk()
            ->assertJsonPath('data.totals.total.amount', 0)->assertJsonPath('data.membership.covered', 1);
        $f->pay($order);

        $second = $f->p->haircutOrder();
        $this->postJson("/api/v1/staff/pos/orders/{$second->public_id}/membership/apply", [], $h + perkKey())->assertOk()
            ->assertJsonPath('data.totals.total.amount', 5400)->assertJsonPath('data.membership.limited', 'MEMBERSHIP_DAILY_LIMIT');
    });

    it('sells a membership from the dashboard by opening a POS sale', function () {
        $f = PerksFixture::make($this);
        $plan = $f->plan();
        $this->actingAs($f->p->owner());
        $res = $this->postJson($this->salonUrl($f->p->b->salon, '/memberships/sell'), ['branch' => $f->p->b->branch->public_id, 'customer' => $f->p->b->customer->public_id, 'plan' => $plan->public_id], perkKey())
            ->assertCreated();
        $order = $f->p->run(fn () => PosOrder::query()->where('public_id', $res->json('data.order'))->sole());
        expect($order->total_amount)->toBe(20000);
        $f->pay($order);
        expect($f->p->run(fn () => CustomerMembership::query()->sole()->status))->toBe('active');
    });

    it('pauses through the dashboard only with membership.pause_cancel', function () {
        $f = PerksFixture::make($this);
        $cm = $f->member($f->plan());
        $url = $this->salonUrl($f->p->b->salon, "/memberships/{$cm->public_id}/pause");
        $this->actingAs($this->memberOf($f->p->b->salon, P::RECEPTIONIST, [$f->p->b->branch]))->postJson($url, ['days' => 3])->assertForbidden();
        app('auth')->forgetGuards();
        $this->actingAs($f->p->owner())->postJson($url, ['days' => 3])->assertOk()->assertJsonPath('data.status', 'paused');
        $this->getJson($this->salonUrl($f->p->b->salon, "/memberships/{$cm->public_id}"))->assertOk()->assertJsonPath('data.status', 'paused')->assertJsonCount(0, 'data.timeline');
    });
});

describe('tenant isolation and the customer app', function () {
    it('never shows salon A loyalty or memberships to salon B', function () {
        $a = PerksFixture::make($this, 'salon-a');
        $b = PerksFixture::make($this, 'salon-b');
        $card = $a->punchCard();
        $cm = $a->member($a->plan());
        $order = $a->p->haircutOrder();

        $this->actingAs($b->p->owner());
        $this->getJson($this->salonUrl($b->p->b->salon, "/loyalty/customers/{$a->p->b->customer->public_id}"))->assertNotFound();
        $this->getJson($this->salonUrl($b->p->b->salon, "/memberships/{$cm->public_id}"))->assertNotFound();
        $this->putJson($this->salonUrl($b->p->b->salon, "/loyalty/programs/{$card->public_id}"), [])->assertNotFound();
        app('auth')->forgetGuards();
        $this->postJson("/api/v1/staff/pos/orders/{$order->public_id}/membership/apply", [], $this->staffHeaders($b->p->owner(), $b->p->b->salon) + perkKey())->assertNotFound();
    });

    it('gives the customer app their own card and memberships only', function () {
        $f = PerksFixture::make($this);
        $f->punchCard();
        $f->haircutSale();
        $f->haircutSale();
        $f->member($f->plan());
        $account = CustomerAccount::query()->create(['phone' => '+97455000001', 'name' => 'Ali', 'locale' => 'en']);
        $f->p->run(fn () => $f->p->b->customer->forceFill(['customer_account_id' => $account->id])->save());
        $salon = $f->p->b->salon->public_id;

        $this->getJson("/api/v1/customer/loyalty?salon={$salon}", $this->customerHeaders($account))->assertOk()
            ->assertJsonPath('data.enabled', true)->assertJsonPath('data.programs.0.punches', 2)->assertJsonPath('data.programs.0.required', 5)
            ->assertJsonPath('data.programs.0.reward_ready', false)->assertJsonCount(2, 'data.programs.0.history');
        $this->getJson("/api/v1/customer/memberships?salon={$salon}", $this->customerHeaders($account))->assertOk()
            ->assertJsonPath('data.memberships.0.status', 'active');

        $stranger = CustomerAccount::query()->create(['phone' => '+97455999999', 'locale' => 'en']);
        app('auth')->forgetGuards();
        $this->getJson("/api/v1/customer/loyalty?salon={$salon}", $this->customerHeaders($stranger))->assertOk()->assertJsonCount(0, 'data.programs');
        $this->getJson("/api/v1/customer/memberships?salon={$salon}", $this->customerHeaders($stranger))->assertOk()->assertJsonCount(0, 'data.memberships');
        Feature::disable($f->p->b->salon, Feature::LOYALTY);
        app('auth')->forgetGuards();
        $this->getJson("/api/v1/customer/loyalty?salon={$salon}", $this->customerHeaders($account))->assertOk()->assertJsonPath('data.enabled', false)->assertJsonCount(0, 'data.programs');
    });
});
