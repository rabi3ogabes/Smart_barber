<?php

use App\Core\Authorization\SyncRolesAndPermissions;
use App\Core\Tenancy\Tenancy;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Membership\Models\MembershipUsage;
use App\Modules\Pos\Enums\ItemType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Tests\Support\PerksFixture;

/*
| Concurrent redemption: 6 tills spend the same loyalty balance (or the last membership use) at the
| same instant, each in its own OS process and MySQL connection. Exactly one may win; the ledger
| balance must equal its SUM. Committed data; the database is reset afterwards.
*/

beforeEach(function () {
    Artisan::call('migrate:fresh');
    app(SyncRolesAndPermissions::class)();
});

afterEach(function () {
    Tenancy::clear();
    Artisan::call('migrate:fresh');
});

/**
 * @param  list<int>  $orderIds
 * @return Collection<int, array<string, mixed>>
 */
function race(PerksFixture $f, string $mode, array $orderIds, int $points = 0)
{
    $goAt = sprintf('%.3f', microtime(true) + 3.0);
    $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => config('database.connections.mysql.database'), 'QUEUE_CONNECTION' => 'sync', 'BROADCAST_CONNECTION' => 'null', 'CACHE_STORE' => 'array'];
    $results = Process::pool(function ($pool) use ($f, $mode, $orderIds, $env, $goAt, $points) {
        foreach ($orderIds as $i => $id) {
            $pool->as("p{$i}")->env($env)->timeout(60)->command([PHP_BINARY, base_path('tests/Support/redeem_once.php'), $mode, (string) $f->p->b->salon->id, (string) $id, (string) $f->p->owner()->id, $goAt, (string) $points]);
        }
    })->start()->wait();

    return collect($results)->map(function ($r) {
        expect($r->successful())->toBeTrue($r->errorOutput());

        return json_decode(trim($r->output()), true) ?? ['raw' => mb_substr($r->output().$r->errorOutput(), 0, 600)];
    })->values();
}

it('lets exactly one of 6 tills spend the same 100 points', function () {
    $f = PerksFixture::make($this, 'race-points');
    $program = $f->pointsProgram(['min_redeem' => 100, 'point_value' => 10]);
    $f->pay($f->p->order([[ItemType::Product, $f->p->wax->public_id, 3]])); // 135 points
    $orders = collect(range(1, 6))->map(fn () => $f->p->haircutOrder()->id)->all();

    $out = race($f, 'points', $orders, 100);

    expect($out->where('ok', true))->toHaveCount(1)
        ->and($out->where('code', 'LOYALTY_INSUFFICIENT_POINTS'))->toHaveCount(5)
        ->and($f->p->run(fn () => LoyaltyAccount::query()->where('program_id', $program->id)->sole()->points_balance))->toBe(35)
        ->and($f->p->run(fn () => (int) LoyaltyTransaction::query()->where('program_id', $program->id)->sum('points')))->toBe(35);
});

it('lets exactly one of 6 tills use the last membership use', function () {
    $f = PerksFixture::make($this, 'race-member');
    $cm = $f->member($f->plan(['max_uses_per_day' => 5, 'extras_discount_bp' => 0, 'services' => [['service_id' => $f->p->b->haircut->id, 'quantity' => 1, 'fair_use_cap' => null]]]));
    $orders = collect(range(1, 6))->map(fn () => $f->p->haircutOrder()->id)->all();

    $out = race($f, 'membership', $orders);

    expect($out->where('ok', true)->where('covered', 1))->toHaveCount(1)
        ->and($out->where('code', 'MEMBERSHIP_QUOTA_USED'))->toHaveCount(5)
        ->and($f->p->run(fn () => (int) MembershipUsage::query()->where('customer_membership_id', $cm->id)->sum('quantity')))->toBe(1);
});
