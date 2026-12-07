<?php

namespace App\Modules\Wallet;

use App\Modules\Loyalty\Events\LoyaltyLedgerChanged;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Contracts\GoogleWallet;
use App\Modules\Wallet\Listeners\RefreshOnLedgerChange;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Providers\PassKitAppleWallet;
use App\Modules\Wallet\Providers\RestGoogleWallet;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wallet module (ADR-021): the punch card as an Apple / Google Wallet pass and a web card, a view
 * of the loyalty ledger. Gated by the `wallet_cards` add-on (plus `loyalty`).
 */
final class WalletServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AppleWallet::class, PassKitAppleWallet::class);
        $this->app->singleton(GoogleWallet::class, RestGoogleWallet::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'wallet_pass' => WalletPass::class,
            'wallet_card_design' => WalletCardDesign::class,
        ]);
        Event::listen(LoyaltyLedgerChanged::class, [RefreshOnLedgerChange::class, 'handle']);
    }
}
