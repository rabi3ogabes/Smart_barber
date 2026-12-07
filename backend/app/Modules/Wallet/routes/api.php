<?php

use App\Modules\Wallet\Http\Controllers\Api\CustomerWalletController;
use App\Modules\Wallet\Http\Controllers\Api\StaffWalletController;
use App\Modules\Wallet\Http\Controllers\Public\PassKitController;
use Illuminate\Support\Facades\Route;

/*
| Wallet cards (api-map.md → Phase 16): the customer's card, the staff desk scan, and Apple's
| PassKit web service (authenticated per pass by its ApplePass token, not by a user).
*/
Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('wallet', [CustomerWalletController::class, 'show'])->name('wallet.show');
    Route::post('wallet', [CustomerWalletController::class, 'store'])->middleware('idempotent')->name('wallet.store');
});

Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api'])->group(function (): void {
    Route::post('wallet/scan', [StaffWalletController::class, 'scan'])->name('wallet.scan');
    Route::post('wallet/passes/{pass}/stamp', [StaffWalletController::class, 'stamp'])->middleware('idempotent')->name('wallet.stamp');
});

Route::prefix('wallet/v1')->name('api.passkit.')->middleware('throttle:passkit')->group(function (): void {
    Route::post('devices/{device}/registrations/{passType}/{serial}', [PassKitController::class, 'register'])->name('register');
    Route::delete('devices/{device}/registrations/{passType}/{serial}', [PassKitController::class, 'unregister'])->name('unregister');
    Route::get('devices/{device}/registrations/{passType}', [PassKitController::class, 'serials'])->name('serials');
    Route::get('passes/{passType}/{serial}', [PassKitController::class, 'pass'])->name('pass');
    Route::post('log', [PassKitController::class, 'log'])->name('log');
});
