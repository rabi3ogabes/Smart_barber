<?php

use App\Modules\Nearby\Http\Controllers\Api\CustomerNearbyController;
use Illuminate\Support\Facades\Route;

/* Nearby alerts for the customer app (api-map.md → Phase 16). */
Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('nearby', [CustomerNearbyController::class, 'show'])->name('nearby.show');
    Route::put('nearby/consent', [CustomerNearbyController::class, 'consent'])->name('nearby.consent');
    Route::post('nearby/entries', [CustomerNearbyController::class, 'entry'])->middleware('throttle:nearby')->name('nearby.entries');
    Route::post('nearby/events/{event}/opened', [CustomerNearbyController::class, 'opened'])->whereNumber('event')->name('nearby.opened');
});
