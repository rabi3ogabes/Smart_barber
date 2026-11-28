<?php

use App\Modules\Pos\Http\Controllers\PosOrderController;
use App\Modules\Pos\Http\Controllers\Web\CashShiftController;
use App\Modules\Pos\Http\Controllers\Web\InvoiceController;
use App\Modules\Pos\Http\Controllers\Web\PosPageController;
use App\Modules\Pos\Http\Controllers\Web\PosSettingsController;
use App\Modules\Pos\Http\Controllers\Web\SalesReportController;
use Illuminate\Support\Facades\Route;

/*
| POS, invoices, cash shifts, sales report (inside the salon subdomain group). Checkout and refund
| require an Idempotency-Key, like the app (rule 6): a double click never charges twice.
*/
Route::get('pos', PosPageController::class)->middleware('can:pos.access')->name('pos');
Route::prefix('pos/orders')->name('pos.orders.')->group(function (): void {
    Route::post('/', [PosOrderController::class, 'store'])->name('store');
    Route::get('{order}', [PosOrderController::class, 'show'])->name('show');
    Route::post('{order}/items', [PosOrderController::class, 'addItem'])->name('items.store');
    Route::patch('{order}/items/{item}', [PosOrderController::class, 'updateItem'])->whereNumber('item')->name('items.update');
    Route::delete('{order}/items/{item}', [PosOrderController::class, 'removeItem'])->whereNumber('item')->name('items.destroy');
    Route::put('{order}/customer', [PosOrderController::class, 'setCustomer'])->name('customer');
    Route::post('{order}/discounts', [PosOrderController::class, 'discount'])->name('discounts.store');
    Route::delete('{order}/discounts/{discount}', [PosOrderController::class, 'removeDiscount'])->whereNumber('discount')->name('discounts.destroy');
    Route::post('{order}/complete', [PosOrderController::class, 'complete'])->middleware('idempotent')->name('complete');
    Route::post('{order}/payment-link', [PosOrderController::class, 'paymentLink'])->name('payment-link');
    Route::post('{order}/refunds', [PosOrderController::class, 'refund'])->middleware('idempotent')->name('refunds');
    Route::post('{order}/void', [PosOrderController::class, 'void'])->name('void');
});

Route::get('invoices', [InvoiceController::class, 'index'])->middleware('can:invoice.view')->name('invoices.index');
Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
Route::get('invoices/{invoice}/receipt', [InvoiceController::class, 'receipt'])->name('invoices.receipt');
Route::post('invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('invoices.send');
Route::get('sales/{order}', [InvoiceController::class, 'order'])->name('sales.show');

Route::get('cash-shifts', [CashShiftController::class, 'index'])->name('cash-shifts.index');
Route::post('cash-shifts', [CashShiftController::class, 'open'])->name('cash-shifts.open');
Route::post('cash-shifts/{shift}/movements', [CashShiftController::class, 'move'])->name('cash-shifts.move');
Route::put('cash-shifts/{shift}/close', [CashShiftController::class, 'close'])->name('cash-shifts.close');
Route::get('cash-shifts/{shift}/report', [CashShiftController::class, 'report'])->name('cash-shifts.report');

Route::get('reports/sales', SalesReportController::class)->middleware('can:report.sales.view')->name('reports.sales');

Route::get('settings/pos', [PosSettingsController::class, 'show'])->name('settings.pos');
Route::put('settings/pos', [PosSettingsController::class, 'update'])->name('settings.pos.update');
