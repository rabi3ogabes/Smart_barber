<?php

use App\Modules\Wallet\Http\Controllers\Admin\AdminWalletController;
use Illuminate\Support\Facades\Route;

/* Super Admin → Wallet & nearby: platform wallet credentials and the nearby-alert ceilings. */
Route::get('wallet', [AdminWalletController::class, 'show'])->name('wallet');
Route::put('wallet/apple', [AdminWalletController::class, 'apple'])->name('wallet.apple');
Route::put('wallet/google', [AdminWalletController::class, 'google'])->name('wallet.google');
Route::post('wallet/test/{provider}', [AdminWalletController::class, 'test'])->whereIn('provider', ['apple', 'google'])->middleware('throttle:10,1')->name('wallet.test');
Route::put('wallet/nearby', [AdminWalletController::class, 'nearby'])->name('wallet.nearby');
