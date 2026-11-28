<?php

use App\Modules\Notification\Http\Controllers\Api\StaffNotificationController;
use App\Modules\Notification\Http\Controllers\Web\NotificationSettingsController;
use App\Modules\Notification\Http\Controllers\Web\WhatsAppSettingsController;
use Illuminate\Support\Facades\Route;

/*
| The dashboard bell, Settings → Notifications and Settings → WhatsApp.
*/
Route::get('notifications/feed', [StaffNotificationController::class, 'index'])->name('notifications.feed');
Route::post('notifications/read-all', [StaffNotificationController::class, 'readAll'])->name('notifications.read-all');
Route::post('notifications/{notification}/read', [StaffNotificationController::class, 'read'])->name('notifications.read');

Route::middleware('can:notification.templates.manage')->group(function (): void {
    Route::get('settings/notifications', [NotificationSettingsController::class, 'show'])->name('settings.notifications');
    Route::put('settings/notifications/channels', [NotificationSettingsController::class, 'channels'])->name('settings.notifications.channels');
    Route::put('settings/notifications/templates', [NotificationSettingsController::class, 'template'])->name('settings.notifications.templates');
});
Route::middleware(['feature:whatsapp', 'can:whatsapp.settings.manage'])->group(function (): void {
    Route::get('settings/whatsapp', [WhatsAppSettingsController::class, 'show'])->name('settings.whatsapp');
    Route::put('settings/whatsapp', [WhatsAppSettingsController::class, 'update'])->name('settings.whatsapp.update');
    Route::post('settings/whatsapp/sync', [WhatsAppSettingsController::class, 'sync'])->name('settings.whatsapp.sync');
});
