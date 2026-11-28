<?php

use App\Modules\Loyalty\Http\Controllers\Api\CustomerLoyaltyController;
use App\Modules\Loyalty\Http\Controllers\PosLoyaltyController;
use Illuminate\Support\Facades\Route;

/*
| Loyalty at the till for the staff app, and the customer's loyalty card (api-map.md → Phase 7).
*/
Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api', 'feature:loyalty'])->group(function (): void {
    Route::get('customers/{customer}/loyalty', [PosLoyaltyController::class, 'customer'])->name('customers.loyalty');
    Route::get('pos/orders/{order}/loyalty', [PosLoyaltyController::class, 'show'])->name('pos.orders.loyalty');
    Route::post('pos/orders/{order}/loyalty/points', [PosLoyaltyController::class, 'points'])->middleware('idempotent')->name('pos.orders.loyalty.points');
    Route::post('pos/orders/{order}/loyalty/rewards/{reward}', [PosLoyaltyController::class, 'reward'])->middleware('idempotent')->name('pos.orders.loyalty.reward');
});

Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('loyalty', [CustomerLoyaltyController::class, 'show'])->name('loyalty.show');
});
