<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Features\Feature;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Commission\Actions\Statements;
use App\Modules\Commission\Models\CommissionRule;
use App\Modules\Pos\Actions\CompletePosOrder;
use Tests\Support\PosFixture;

function ihFixture(object $test): PosFixture
{
    $f = PosFixture::make($test);
    Feature::enable($f->b->salon, Feature::INVENTORY);
    Feature::enable($f->b->salon, Feature::COMMISSION);
    $f->run(fn () => $f->wax->forceFill(['barcode' => '6281234567890'])->save());

    return $f;
}

function ihMember(object $test, PosFixture $f, string $role): User
{
    $u = $test->memberOf($f->b->salon, $role, [$f->b->branch]);
    $test->enableTwoFactor($u);

    return $u;
}

it('looks up products by barcode for the POS and adjusts, transfers and counts through the dashboard', function () {
    $f = ihFixture($this);
    $url = fn (string $p) => $this->salonUrl($f->b->salon, $p);
    $branch = $f->b->branch->public_id;

    $this->actingAs($f->owner(), 'web')->getJson($url("/products/lookup?code=6281234567890&branch={$branch}"))->assertOk()
        ->assertJsonPath('data.sku', 'WAX-1')->assertJsonPath('data.on_hand', 0);
    $this->getJson($url('/products/lookup?code=nope'))->assertNotFound()->assertJsonPath('code', 'PRODUCT_NOT_FOUND');

    $this->postJson($url('/inventory/adjustments'), ['branch' => $branch, 'product' => $f->wax->public_id, 'quantity' => 12, 'reason' => 'opening stock'])->assertCreated();
    $this->putJson($url('/inventory/thresholds'), ['branch' => $branch, 'product' => $f->wax->public_id, 'threshold' => 5])->assertOk()->assertJsonPath('data.low', false);
    $this->getJson($url("/inventory/movements?branch={$branch}"))->assertOk()->assertJsonPath('data.0.type', 'adjustment')->assertJsonPath('data.0.quantity', 12);
    $this->get($url('/inventory'))->assertOk()->assertInertia(fn ($p) => $p->component('Inventory/Index')->where('rows.0.on_hand', 12)->where('rows.0.threshold', 5));

    $take = $this->postJson($url('/inventory/stocktakes'), ['branch' => $branch])->assertCreated()->json('data.id');
    $this->putJson($url("/inventory/stocktakes/{$take}/counts"), ['counts' => [['product' => $f->wax->public_id, 'counted' => 11]]])->assertOk();
    $this->postJson($url("/inventory/stocktakes/{$take}/complete"))->assertOk()->assertJsonPath('data.report.variance_units', -1)
        ->assertJsonPath('data.report.lines.0.variance', -1);

    $supplier = $this->postJson($url('/inventory/suppliers'), ['name' => 'Gulf Grooming Supplies'])->assertCreated()->json('data.id');
    $po = $this->postJson($url('/inventory/purchase-orders'), ['branch' => $branch, 'supplier' => $supplier, 'lines' => [['product' => $f->wax->public_id, 'quantity' => 6, 'unit_cost' => 2100]]])
        ->assertCreated()->assertJsonPath('data.total.amount', 12600)->json('data.id');
    $this->postJson($url("/inventory/purchase-orders/{$po}/order"))->assertOk()->assertJsonPath('data.status', 'ordered');
    $this->postJson($url("/inventory/purchase-orders/{$po}/receive"), ['lines' => [['product' => $f->wax->public_id, 'quantity' => 6]]])->assertOk()->assertJsonPath('data.status', 'received');
    $this->getJson($url("/products/lookup?code=WAX-1&branch={$branch}"))->assertJsonPath('data.on_hand', 17);

    // A receptionist sees stock but can't change it; a barber can't see stock at all.
    $this->actingAs(ihMember($this, $f, P::RECEPTIONIST), 'web')->get($url('/inventory'))->assertOk();
    $this->postJson($url('/inventory/adjustments'), ['branch' => $branch, 'product' => $f->wax->public_id, 'quantity' => -1, 'reason' => 'oops'])->assertForbidden();
    $barber = User::query()->findOrFail($f->b->barberA->user_id);
    $this->enableTwoFactor($barber);
    $this->actingAs($barber, 'web')->get($url('/inventory'))->assertForbidden();
});

it('lets approvers build, approve and export statements, and barbers read only their own', function () {
    $f = ihFixture($this);
    $f->run(fn () => CommissionRule::query()->create(['applies_to' => 'service', 'calc' => 'percent', 'value' => 2000, 'effective_from' => '2020-01-01', 'created_by' => $f->owner()->id]));
    $f->openShift(0);
    $order = $f->haircutOrder(); // barber A
    $f->run(fn () => app(CompletePosOrder::class)($order, $f->owner(), [['method' => 'cash', 'amount' => 6000]]));
    $url = fn (string $p) => $this->salonUrl($f->b->salon, $p);
    $today = now('Asia/Qatar')->toDateString();

    $acct = ihMember($this, $f, P::ACCOUNTANT);
    $id = $this->actingAs($acct, 'web')->postJson($url('/commissions/statements'), ['barber' => $f->b->barberA->public_id, 'from' => $today, 'to' => $today])
        ->assertCreated()->assertJsonPath('data.total.amount', 1200)->assertJsonPath('data.lines.0.commission.amount', 1200)->json('data.id');
    $this->postJson($url("/commissions/statements/{$id}/deductions"), ['amount' => 200, 'reason' => 'Uniform'])->assertCreated()->assertJsonPath('data.total.amount', 1000);
    $this->postJson($url("/commissions/statements/{$id}/approve"))->assertOk()->assertJsonPath('data.locked', true);
    $this->postJson($url("/commissions/statements/{$id}/deductions"), ['amount' => 100, 'reason' => 'Late'])->assertStatus(409)->assertJsonPath('code', 'COMMISSION_STATEMENT_LOCKED');

    $pdf = $this->get($url("/commissions/statements/{$id}/pdf"))->assertOk();
    expect($pdf->headers->get('Content-Type'))->toBe('application/pdf')->and(substr((string) $pdf->getContent(), 0, 4))->toBe('%PDF');
    $csv = $this->get($url("/commissions/export.csv?from={$today}&to={$today}"))->assertOk()->streamedContent();
    expect($csv)->toContain('barber_id,barber_name_en')->toContain(',approved,QAR,12.00,0.00,0.00,2.00,10.00,');

    // The barber sees their own statement in the staff app and the dashboard; barber B gets 404.
    $a = User::query()->findOrFail($f->b->barberA->user_id);
    $h = $this->staffHeaders($a, $f->b->salon);
    $this->getJson('/api/v1/staff/me/commissions', $h)->assertOk()->assertJsonPath('data.statements.0.id', $id)->assertJsonPath('data.statements.0.total.amount', 1000);
    $this->getJson("/api/v1/staff/me/commissions/{$id}", $h)->assertOk()->assertJsonPath('data.deduction_items.0.reason', 'Uniform');
    app('auth')->forgetGuards();
    $b = User::query()->findOrFail($f->b->barberB->user_id);
    $this->getJson("/api/v1/staff/me/commissions/{$id}", $this->staffHeaders($b, $f->b->salon))->assertNotFound();
    app('auth')->forgetGuards();
    $this->enableTwoFactor($b);
    $this->actingAs($b, 'web')->getJson($url("/commissions/statements/{$id}"))->assertNotFound();
    $this->postJson($url('/commissions/statements'), ['barber' => $f->b->barberB->public_id, 'from' => $today, 'to' => $today])->assertForbidden();

    // A branch manager sees statements of barbers in their branches only.
    $this->actingAs(ihMember($this, $f, P::BRANCH_MANAGER), 'web')->getJson($url("/commissions/statements/{$id}"))->assertOk();
    $lusail = $f->run(fn () => Branch::query()->create(['name' => ['ar' => 'لوسيل', 'en' => 'Lusail'], 'timezone' => 'Asia/Qatar']));
    $elsewhere = $this->memberOf($f->b->salon, P::BRANCH_MANAGER, [$lusail]);
    $this->enableTwoFactor($elsewhere);
    $this->actingAs($elsewhere, 'web')->getJson($url("/commissions/statements/{$id}"))->assertNotFound();
    $this->get($url('/commissions'))->assertOk()->assertInertia(fn ($p) => $p->has('statements', 0));

    // Rules: only the owner and the accountant.
    $this->actingAs($acct, 'web')->postJson($url('/commissions/rules'), ['applies_to' => 'product', 'calc' => 'percent', 'value' => 20000, 'effective_from' => $today])
        ->assertStatus(422)->assertJsonPath('code', 'COMMISSION_RULE_INVALID');
    $this->postJson($url('/commissions/rules'), ['applies_to' => 'product', 'target_type' => 'product', 'target' => $f->wax->public_id, 'barber' => $f->b->barberA->public_id,
        'calc' => 'fixed', 'value' => 300, 'tiers' => [['from_amount' => 50000, 'value' => 500]], 'effective_from' => $today])->assertCreated()->assertJsonPath('data.level', 1);
    $this->actingAs(ihMember($this, $f, P::GENERAL_MANAGER), 'web')->get($url('/commissions/rules'))->assertForbidden();
    expect(app(Statements::class) instanceof Statements)->toBeTrue();
});
