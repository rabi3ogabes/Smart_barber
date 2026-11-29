<?php

use App\Modules\Commission\Http\Controllers\Web\CommissionController;
use Illuminate\Support\Facades\Route;

/*
| Commissions (ADR-018; api-map.md → Phase 13), with the plan's `commission` feature. GETs that take
| an id sit outside the `can:` groups; the controller checks `commission.view` and ownership.
*/
Route::middleware('feature:commission')->group(function (): void {
    Route::get('commissions', [CommissionController::class, 'page'])->middleware('can:commission.view')->name('commissions');
    Route::get('commissions/statements/{statement}', [CommissionController::class, 'show'])->name('commissions.statements.show');
    Route::get('commissions/statements/{statement}/pdf', [CommissionController::class, 'pdf'])->name('commissions.statements.pdf');
    Route::middleware('can:commission.statement.approve')->group(function (): void {
        Route::post('commissions/statements', [CommissionController::class, 'generate'])->name('commissions.statements.store');
        Route::post('commissions/statements/{statement}/deductions', [CommissionController::class, 'deduct'])->name('commissions.deductions.store');
        Route::delete('commissions/deductions/{deduction}', [CommissionController::class, 'removeDeduction'])->whereNumber('deduction')->name('commissions.deductions.destroy');
        Route::post('commissions/statements/{statement}/approve', [CommissionController::class, 'approve'])->name('commissions.statements.approve');
    });
    Route::get('commissions/export.csv', [CommissionController::class, 'export'])->middleware('can:commission.statement.approve')->name('commissions.export');
    Route::middleware('can:commission.rules.manage')->group(function (): void {
        Route::get('commissions/rules', [CommissionController::class, 'rules'])->name('commissions.rules');
        Route::post('commissions/rules', [CommissionController::class, 'saveRule'])->name('commissions.rules.store');
        Route::put('commissions/rules/{rule}', [CommissionController::class, 'saveRule'])->name('commissions.rules.update');
        Route::put('commissions/tips-share', [CommissionController::class, 'tipsShare'])->name('commissions.tips-share');
    });
});
