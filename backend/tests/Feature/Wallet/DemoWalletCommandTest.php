<?php

use App\Core\Features\Feature;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Nearby\Models\NearbyZone;
use App\Modules\Wallet\Models\WalletPass;

it('sets up wallet and nearby demo data on a demo salon, and is safe to run again', function () {
    $this->artisan('smartbarber:demo-salon', ['slug' => 'demo'])->assertSuccessful();
    $this->artisan('smartbarber:demo-wallet', ['slug' => 'demo', '--admin-email' => 'admin@demo.test'])->assertSuccessful();
    $this->artisan('smartbarber:demo-wallet', ['slug' => 'demo', '--admin-email' => 'admin@demo.test'])->assertSuccessful();

    $salon = Salon::query()->where('slug', 'demo')->firstOrFail();
    expect(Feature::enabled($salon, Feature::WALLET_CARDS))->toBeTrue()
        ->and(Feature::enabled($salon, Feature::NEARBY_ALERTS))->toBeTrue()
        ->and(PlatformAdmin::query()->where('email', 'admin@demo.test')->count())->toBe(1);

    Tenancy::runAs($salon, function () {
        expect(WalletPass::query()->count())->toBe(1)
            ->and(NearbyZone::query()->where('is_active', true)->count())->toBe(1);
        $pass = WalletPass::query()->firstOrFail();
        expect(LoyaltyAccount::query()->where('program_id', $pass->program_id)->where('customer_id', $pass->customer_id)->value('punches'))->toBe(3);
    });

    $this->get('/w/'.WalletPass::query()->withoutGlobalScopes()->firstOrFail()->token)->assertOk();
});

it('refuses an unknown salon', function () {
    $this->artisan('smartbarber:demo-wallet', ['slug' => 'nope'])->assertFailed();
});
