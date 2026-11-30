<?php

namespace App\Providers;

use App\Core\Identity\Models\PlatformAdmin;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');
    }

    /**
     * Register the Horizon gate.
     *
     * Who can open Horizon (replaces the default viewHorizon gate).
     */
    protected function authorization(): void
    {
        // Platform admins only, signed in on the console with 2FA (Phase 15 audit, SEC-08). Horizon is
        // served on the admin host, so the platform session is the one sent with the request.
        Horizon::auth(function ($request): bool {
            $admin = $request->user('platform');

            return app()->environment('local') || ($admin instanceof PlatformAdmin && ($admin->hasTwoFactorEnabled() || ! $admin->requiresTwoFactor()));
        });
    }
}
