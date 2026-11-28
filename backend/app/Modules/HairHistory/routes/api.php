<?php

use App\Modules\HairHistory\Http\Controllers\Api\CustomerHairController;
use App\Modules\HairHistory\Http\Controllers\Api\StaffHairController;
use Illuminate\Support\Facades\Route;

/*
| Haircut history (api-map.md → Phase 8): the staff app's customer card, history capture and
| consented photos; the customer's history, favourite styles, photo consent and "Same as last time".
*/
Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api'])->group(function (): void {
    Route::get('haircut-styles', [StaffHairController::class, 'styles'])->name('haircut-styles');
    Route::get('customers/{customer}/card', [StaffHairController::class, 'card'])->name('customers.card');
    Route::get('customers/{customer}/hair-history', [StaffHairController::class, 'history'])->name('customers.hair-history');
    Route::post('customers/{customer}/photo-consent', [StaffHairController::class, 'consent'])->middleware('idempotent:optional')->name('customers.photo-consent');
    Route::post('bookings/{booking}/hair-history', [StaffHairController::class, 'record'])->middleware('idempotent:optional')->name('bookings.hair-history');
    Route::post('hair-history/{history}/photos', [StaffHairController::class, 'photo'])->middleware('idempotent:optional')->name('hair-history.photos');
});

Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('hair-history', [CustomerHairController::class, 'index'])->name('hair-history.index');
    Route::get('hair-history/{history}', [CustomerHairController::class, 'show'])->name('hair-history.show');
    Route::get('haircut-styles', [CustomerHairController::class, 'styles'])->name('haircut-styles');
    Route::put('favourite-styles/{style}', [CustomerHairController::class, 'favourite'])->name('favourite-styles.put');
    Route::delete('favourite-styles/{style}', [CustomerHairController::class, 'favourite'])->name('favourite-styles.delete');
    Route::get('photo-consent', [CustomerHairController::class, 'consent'])->name('photo-consent.show');
    Route::put('photo-consent', [CustomerHairController::class, 'updateConsent'])->name('photo-consent.update');
    Route::get('same-as-last-time', [CustomerHairController::class, 'sameAsLastTime'])->name('same-as-last-time');
});
