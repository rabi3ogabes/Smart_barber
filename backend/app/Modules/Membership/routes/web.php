<?php

use App\Modules\Membership\Http\Controllers\PosMembershipController;
use App\Modules\Membership\Http\Controllers\Web\MembershipController;
use Illuminate\Support\Facades\Route;

/*
| Memberships (inside the salon subdomain group), gated by the salon's `membership` feature.
*/
Route::middleware('feature:membership')->group(function (): void {
    Route::get('memberships', [MembershipController::class, 'index'])->middleware('can:membership.view')->name('memberships.index');
    Route::post('membership-plans', [MembershipController::class, 'store'])->name('membership-plans.store');
    Route::put('membership-plans/{plan}', [MembershipController::class, 'update'])->name('membership-plans.update');
    Route::post('memberships/sell', [MembershipController::class, 'sell'])->middleware('idempotent')->name('memberships.sell');
    Route::get('memberships/{membership}', [MembershipController::class, 'show'])->name('memberships.show');
    Route::post('memberships/{membership}/pause', [MembershipController::class, 'pause'])->name('memberships.pause');
    Route::post('memberships/{membership}/resume', [MembershipController::class, 'resume'])->name('memberships.resume');
    Route::post('memberships/{membership}/cancel', [MembershipController::class, 'cancel'])->name('memberships.cancel');

    Route::get('pos/orders/{order}/membership', [PosMembershipController::class, 'show'])->name('pos.orders.membership');
    Route::post('pos/orders/{order}/membership/apply', [PosMembershipController::class, 'apply'])->middleware('idempotent')->name('pos.orders.membership.apply');
    Route::post('pos/orders/{order}/membership/sell', [PosMembershipController::class, 'sell'])->middleware('idempotent')->name('pos.orders.membership.sell');
});
