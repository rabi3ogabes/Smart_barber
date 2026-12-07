<?php

use App\Modules\Wallet\Http\Controllers\Web\WalletController;
use Illuminate\Support\Facades\Route;

/*
| Wallet cards (inside the salon subdomain group). The page itself is always reachable so it can
| show the unlock offer; every write checks the `wallet_cards` add-on and the permission.
*/
Route::get('wallet', [WalletController::class, 'index'])->name('wallet.index');
Route::put('wallet/programs/{program}/design', [WalletController::class, 'save'])->name('wallet.design');
Route::post('wallet/logo', [WalletController::class, 'logo'])->middleware('throttle:20,1')->name('wallet.logo');
Route::get('wallet/logo', [WalletController::class, 'showLogo'])->name('wallet.logo.show');
Route::post('wallet/scan', [WalletController::class, 'scan'])->middleware('throttle:60,1')->name('wallet.scan');
Route::post('wallet/passes/{pass}/stamp', [WalletController::class, 'stamp'])->middleware('idempotent')->name('wallet.stamp');
