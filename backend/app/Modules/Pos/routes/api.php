<?php

use App\Modules\Pos\Http\Controllers\Api\CustomerInvoiceController;
use App\Modules\Pos\Http\Controllers\Api\StaffBookingSaleController;
use App\Modules\Pos\Http\Controllers\Api\StaffRevenueController;
use App\Modules\Pos\Http\Controllers\PosOrderController;
use App\Modules\Pos\Http\Controllers\Web\InvoiceController;
use Illuminate\Support\Facades\Route;

/*
| POS for the staff app (api-map.md → Phase 6; screens arrive in Phase 8) and the customer's invoices.
*/
Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api'])->group(function (): void {
    Route::post('pos/orders', [PosOrderController::class, 'store'])->middleware('idempotent')->name('pos.orders.store');
    Route::get('pos/orders/{order}', [PosOrderController::class, 'show'])->name('pos.orders.show');
    Route::post('pos/orders/{order}/items', [PosOrderController::class, 'addItem'])->middleware('idempotent:optional')->name('pos.orders.items.store');
    Route::delete('pos/orders/{order}/items/{item}', [PosOrderController::class, 'removeItem'])->whereNumber('item')->name('pos.orders.items.destroy');
    Route::post('pos/orders/{order}/discounts', [PosOrderController::class, 'discount'])->middleware('idempotent:optional')->name('pos.orders.discounts.store');
    Route::post('pos/orders/{order}/complete', [PosOrderController::class, 'complete'])->middleware('idempotent')->name('pos.orders.complete');
    Route::post('pos/orders/{order}/refunds', [PosOrderController::class, 'refund'])->middleware('idempotent')->name('pos.orders.refunds');
    Route::post('pos/orders/{order}/void', [PosOrderController::class, 'void'])->name('pos.orders.void');
    // Phase 8: the barber's handoff to the till and their own revenue today.
    Route::post('bookings/{booking}/sale', [StaffBookingSaleController::class, 'open'])->middleware('idempotent:optional')->name('bookings.sale');
    Route::post('bookings/{booking}/sale/items', [StaffBookingSaleController::class, 'addItem'])->middleware('idempotent')->name('bookings.sale.items');
    Route::get('me/revenue', StaffRevenueController::class)->name('me.revenue');
    Route::post('invoices/{invoice}/send', [InvoiceController::class, 'send'])->middleware('idempotent:optional')->name('invoices.send');
});

Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('invoices', [CustomerInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/{invoice}', [CustomerInvoiceController::class, 'show'])->name('invoices.show');
});
