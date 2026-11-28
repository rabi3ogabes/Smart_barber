<?php

use App\Modules\Marketing\Http\Controllers\Web\AutomationController;
use App\Modules\Marketing\Http\Controllers\Web\CampaignController;
use App\Modules\Marketing\Http\Controllers\Web\OfferCodeController;
use App\Modules\Marketing\Http\Controllers\Web\SegmentController;
use Illuminate\Support\Facades\Route;

/*
| Marketing (inside the salon subdomain group), gated by the `marketing` feature. Approval is
| enforced in the workflow (campaign.approve), not only by the route.
*/
Route::middleware('feature:marketing')->prefix('marketing')->name('marketing.')->group(function (): void {
    Route::middleware('can:campaign.view')->group(function (): void {
        Route::get('/', [CampaignController::class, 'index'])->name('campaigns.index');
        Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
        Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
        Route::post('campaigns/{campaign}/{action}', [CampaignController::class, 'transition'])->whereIn('action', ['submit', 'approve', 'reject', 'cancel'])->name('campaigns.transition');
        Route::get('segments', [SegmentController::class, 'index'])->name('segments.index');
        Route::post('segments/preview', [SegmentController::class, 'preview'])->name('segments.preview');
        Route::post('segments', [SegmentController::class, 'store'])->name('segments.store');
        Route::put('segments/{segment}', [SegmentController::class, 'update'])->name('segments.update');
        Route::delete('segments/{segment}', [SegmentController::class, 'destroy'])->name('segments.destroy');
        Route::get('automations', [AutomationController::class, 'index'])->name('automations.index');
        Route::post('automations', [AutomationController::class, 'store'])->name('automations.store');
        Route::put('automations/{rule}', [AutomationController::class, 'update'])->name('automations.update');
        Route::post('automations/{rule}/approve', [AutomationController::class, 'approve'])->name('automations.approve');
    });
    // Pages for one campaign check campaign.view in the controller.
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('campaigns/{campaign}/report', [CampaignController::class, 'report'])->name('campaigns.report');
    Route::middleware('can:offer_code.manage')->group(function (): void {
        Route::get('offer-codes', [OfferCodeController::class, 'index'])->name('offer-codes.index');
        Route::post('offer-codes', [OfferCodeController::class, 'store'])->name('offer-codes.store');
        Route::put('offer-codes/{code}', [OfferCodeController::class, 'update'])->name('offer-codes.update');
    });
});
Route::post('pos/orders/{order}/offer-code', [OfferCodeController::class, 'apply'])->middleware('feature:marketing')->name('pos.orders.offer-code');
