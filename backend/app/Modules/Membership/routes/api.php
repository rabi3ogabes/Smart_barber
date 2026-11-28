<?php

use App\Modules\Membership\Http\Controllers\Api\CustomerMembershipController;
use App\Modules\Membership\Http\Controllers\PosMembershipController;
use Illuminate\Support\Facades\Route;

/*
| Memberships at the till for the staff app, and the customer's memberships (api-map.md → Phase 7).
*/
Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api', 'feature:membership'])->group(function (): void {
    Route::get('pos/orders/{order}/membership', [PosMembershipController::class, 'show'])->name('pos.orders.membership');
    Route::post('pos/orders/{order}/membership/apply', [PosMembershipController::class, 'apply'])->middleware('idempotent')->name('pos.orders.membership.apply');
    Route::post('pos/orders/{order}/membership/sell', [PosMembershipController::class, 'sell'])->middleware('idempotent')->name('pos.orders.membership.sell');
});

Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('memberships', [CustomerMembershipController::class, 'index'])->name('memberships.index');
});
