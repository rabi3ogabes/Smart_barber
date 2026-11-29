<?php

use App\Modules\Notification\Http\Controllers\Api\CustomerNotificationController;
use App\Modules\Notification\Http\Controllers\Api\StaffNotificationController;
use App\Modules\Notification\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Notifications (api-map.md → Phase 11): the in-app centres, messaging consent, WhatsApp webhooks.
*/
Route::prefix('customer')->name('api.customer.')->middleware(['auth:customer', 'throttle:api'])->group(function (): void {
    Route::get('notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/unread', [CustomerNotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('notifications/read-all', [CustomerNotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [CustomerNotificationController::class, 'read'])->name('notifications.read');
    Route::get('communication-consents', [CustomerNotificationController::class, 'consents'])->name('consents.show');
    Route::put('communication-consents', [CustomerNotificationController::class, 'updateConsents'])->name('consents.update');
});

Route::prefix('staff')->name('api.staff.')->middleware(['auth:staff', 'tenant.token', 'throttle:api'])->group(function (): void {
    Route::get('notifications', [StaffNotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/unread', [StaffNotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('notifications/read-all', [StaffNotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [StaffNotificationController::class, 'read'])->name('notifications.read');
    Route::post('customers/{customer}/communication-consent', [StaffNotificationController::class, 'consent'])->name('customers.communication-consent');
});

// Meta calls these: GET to verify the subscription, POST with signed deliveries (ADR-016).
Route::get('webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:60,1')->name('webhooks.whatsapp.verify');
Route::post('webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:600,1')->name('webhooks.whatsapp');
