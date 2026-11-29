<?php

use App\Modules\Billing\Http\Controllers\Web\BillingController;
use App\Modules\Billing\Http\Controllers\Web\SupportAccessController;
use Illuminate\Support\Facades\Route;

/*
| Settings → Billing and Support access (ADR-019; api-map.md → Phase 14). Named billing.* and
| support-access.* so they stay usable while the salon is suspended (EnsureSalonWritable).
*/
Route::get('settings/billing', [BillingController::class, 'page'])->middleware('can:billing.view')->name('billing');
Route::get('settings/billing/preview', [BillingController::class, 'preview'])->name('billing.preview');
Route::get('settings/billing/invoices/{invoice}/pdf', [BillingController::class, 'pdf'])->name('billing.invoices.pdf');
Route::middleware('can:billing.manage')->group(function (): void {
    Route::post('settings/billing/start', [BillingController::class, 'start'])->name('billing.start');
    Route::post('settings/billing/convert', [BillingController::class, 'convert'])->name('billing.convert');
    Route::post('settings/billing/change', [BillingController::class, 'change'])->name('billing.change');
    Route::post('settings/billing/addons', [BillingController::class, 'addAddon'])->name('billing.addons.store');
    Route::delete('settings/billing/addons/{addon}', [BillingController::class, 'removeAddon'])->name('billing.addons.destroy');
    Route::post('settings/billing/coupon', [BillingController::class, 'coupon'])->name('billing.coupon');
    Route::post('settings/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
    Route::post('settings/billing/resume', [BillingController::class, 'resume'])->name('billing.resume');
    Route::post('settings/billing/invoices/{invoice}/pay', [BillingController::class, 'pay'])->name('billing.invoices.pay');
});
Route::get('settings/support-access', [SupportAccessController::class, 'index'])->middleware('can:salon.settings.view')->name('support-access.index');
Route::post('support-access/end', [SupportAccessController::class, 'end'])->name('support-access.end');
