<?php

namespace App\Modules\Notification;

use App\Core\Contracts\NotificationChannel;
use App\Core\Contracts\PushProvider;
use App\Core\Contracts\WhatsAppProvider;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Events\BookingConfirmed;
use App\Modules\Booking\Events\BookingCreated;
use App\Modules\Booking\Events\BookingRescheduled;
use App\Modules\Customer\Events\CustomerAnonymising;
use App\Modules\Loyalty\Events\LoyaltyRewardReady;
use App\Modules\Notification\Listeners\EraseCustomerMessages;
use App\Modules\Notification\Listeners\NotificationListeners;
use App\Modules\Notification\Models\InAppNotification;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Providers\CloudApiWhatsAppProvider;
use App\Modules\Notification\Providers\FcmPushProvider;
use App\Modules\Pos\Events\PosOrderCompleted;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Notification module (L7): the hub behind Core's NotificationChannel, templates, logs, the
 * in-app centre, consent, WhatsApp (ADR-016). Real providers are bound when configured.
 */
final class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NotificationChannel::class, NotificationService::class);
        if ((string) config('smartbarber.push.fcm.project_id') !== '' && is_readable((string) config('smartbarber.push.fcm.credentials'))) {
            $this->app->singleton(PushProvider::class, fn () => new FcmPushProvider((string) config('smartbarber.push.fcm.project_id'), (string) config('smartbarber.push.fcm.credentials')));
        }
        if (config('smartbarber.whatsapp.provider') === 'cloud_api') {
            $this->app->singleton(WhatsAppProvider::class, fn () => new CloudApiWhatsAppProvider((string) config('smartbarber.whatsapp.graph_version', 'v21.0')));
        }
    }

    public function boot(): void
    {
        // Account deletion clears what was said to the customer (Phase 15 audit, DATA-03).
        Event::listen(CustomerAnonymising::class, EraseCustomerMessages::class);
        Relation::morphMap(['notification_log' => NotificationLog::class, 'in_app_notification' => InAppNotification::class]);
        Event::listen(BookingConfirmed::class, [NotificationListeners::class, 'confirmed']);
        Event::listen(BookingRescheduled::class, [NotificationListeners::class, 'rescheduled']);
        Event::listen(BookingCancelled::class, [NotificationListeners::class, 'cancelled']);
        Event::listen(BookingCreated::class, [NotificationListeners::class, 'created']);
        Event::listen(LoyaltyRewardReady::class, [NotificationListeners::class, 'rewardReady']);
        Event::listen(PosOrderCompleted::class, [NotificationListeners::class, 'receipt']);
    }
}
