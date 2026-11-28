<?php

use App\Modules\Loyalty\Http\Controllers\PosLoyaltyController;
use App\Modules\Loyalty\Http\Controllers\Web\LoyaltyController;
use Illuminate\Support\Facades\Route;

/*
| Loyalty (inside the salon subdomain group), gated by the salon's `loyalty` feature. Spending at
| the till requires an Idempotency-Key (rule 6).
*/
Route::middleware('feature:loyalty')->group(function (): void {
    Route::get('loyalty', [LoyaltyController::class, 'index'])->middleware('can:loyalty.view')->name('loyalty.index');
    Route::post('loyalty/programs', [LoyaltyController::class, 'store'])->name('loyalty.programs.store');
    Route::put('loyalty/programs/{program}', [LoyaltyController::class, 'update'])->name('loyalty.programs.update');
    Route::get('loyalty/customers/{customer}', [LoyaltyController::class, 'customer'])->name('loyalty.customers.show');
    Route::post('loyalty/customers/{customer}/adjust', [LoyaltyController::class, 'adjust'])->middleware('idempotent')->name('loyalty.customers.adjust');

    Route::get('pos/orders/{order}/loyalty', [PosLoyaltyController::class, 'show'])->name('pos.orders.loyalty');
    Route::post('pos/orders/{order}/loyalty/points', [PosLoyaltyController::class, 'points'])->middleware('idempotent')->name('pos.orders.loyalty.points');
    Route::post('pos/orders/{order}/loyalty/rewards/{reward}', [PosLoyaltyController::class, 'reward'])->middleware('idempotent')->name('pos.orders.loyalty.reward');
});
