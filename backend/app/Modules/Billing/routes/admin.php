<?php

use App\Modules\Billing\Http\Controllers\Admin\AdminCatalogController as Catalog;
use App\Modules\Billing\Http\Controllers\Admin\AdminSalonController as Salons;
use App\Modules\Billing\Http\Controllers\Admin\AdminSystemController as System;
use Illuminate\Support\Facades\Route;

/*
| Super Admin console (admin.{domain}; ADR-019; api-map.md → Phase 14). Platform guard, 2FA
| mandatory (two-factor.enrolled:platform.two-factor.setup on the enclosing group).
*/
Route::get('/', [System::class, 'overview'])->name('home');
Route::get('salons', [Salons::class, 'index'])->name('salons');
Route::get('salons/{salon}', [Salons::class, 'show'])->name('salons.show');
Route::post('salons/{salon}/subscription', [Salons::class, 'subscribe'])->name('salons.subscribe');
Route::post('salons/{salon}/subscription/change', [Salons::class, 'change'])->name('salons.change');
Route::post('salons/{salon}/subscription/status', [Salons::class, 'status'])->name('salons.status');
Route::post('salons/{salon}/subscription/addons', [Salons::class, 'addon'])->name('salons.addons');
Route::put('salons/{salon}/overrides', [Salons::class, 'overrides'])->name('salons.overrides');
Route::post('salons/{salon}/credits', [Salons::class, 'credit'])->name('salons.credits');
Route::post('salons/{salon}/notes', [Salons::class, 'note'])->name('salons.notes');
Route::post('salons/{salon}/impersonate', [Salons::class, 'impersonate'])->middleware('throttle:10,1')->name('salons.impersonate');

Route::get('plans', [Catalog::class, 'plans'])->name('plans');
Route::post('plans', [Catalog::class, 'savePlan'])->name('plans.store');
Route::put('plans/{plan}', [Catalog::class, 'savePlan'])->name('plans.update');
Route::post('addons', [Catalog::class, 'saveAddon'])->name('addons.store');
Route::put('addons/{addon}', [Catalog::class, 'saveAddon'])->name('addons.update');
Route::get('subscriptions', [Catalog::class, 'subscriptions'])->name('subscriptions');
Route::get('coupons', [Catalog::class, 'coupons'])->name('coupons');
Route::post('coupons', [Catalog::class, 'saveCoupon'])->name('coupons.store');
Route::put('coupons/{coupon}', [Catalog::class, 'saveCoupon'])->name('coupons.update');

Route::get('invoices', [System::class, 'invoices'])->name('invoices');
Route::post('invoices/{invoice}/mark-paid', [System::class, 'markPaid'])->name('invoices.paid');
Route::post('invoices/{invoice}/void', [System::class, 'void'])->name('invoices.void');
Route::get('invoices/{invoice}/pdf', [System::class, 'pdf'])->name('invoices.pdf');
Route::get('settings', [System::class, 'settings'])->name('settings');
Route::put('settings', [System::class, 'saveSettings'])->name('settings.update');
Route::put('settings/security', [System::class, 'saveSecurity'])->name('settings.security');
Route::get('audit-log', [System::class, 'audit'])->name('audit');
Route::get('health', [System::class, 'health'])->name('health');
