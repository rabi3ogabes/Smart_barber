<?php

namespace App\Core;

use App\Core\Authorization\Access;
use App\Core\Contracts\AiTextProvider;
use App\Core\Contracts\NotificationChannel;
use App\Core\Contracts\OtpProvider;
use App\Core\Contracts\PaymentGateway;
use App\Core\Contracts\PlanLimits;
use App\Core\Contracts\PushProvider;
use App\Core\Contracts\SmsProvider;
use App\Core\Contracts\StorageService;
use App\Core\Contracts\UsageMeter;
use App\Core\Contracts\WhatsAppProvider;
use App\Core\Identity\Models\CustomerAccount;
use App\Core\Identity\Models\PersonalAccessToken;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Models\User;
use App\Core\Media\DiskStorageService;
use App\Core\Media\Media;
use App\Core\Providers\DatabaseUsageMeter;
use App\Core\Providers\Fakes\FakeAiTextProvider;
use App\Core\Providers\Fakes\FakePaymentGateway;
use App\Core\Providers\Fakes\FakeWhatsAppProvider;
use App\Core\Providers\Fakes\LogNotificationChannel;
use App\Core\Providers\Fakes\LogOtpProvider;
use App\Core\Providers\Fakes\LogPushProvider;
use App\Core\Providers\Fakes\LogSmsProvider;
use App\Core\Providers\Sms\SmsOtpProvider;
use App\Core\Providers\Sms\TwilioSmsProvider;
use App\Core\Providers\UnlimitedPlanLimits;
use App\Core\Tenancy\CurrentSalon;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Models\SalonMembership;
use App\Core\Tenancy\Tenancy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentSalon::class);

        // Provider contracts → dev/test implementations. Real adapters replace these per phase.
        if (config('smartbarber.sms.provider') === 'twilio') {
            $this->app->singleton(SmsProvider::class, fn () => new TwilioSmsProvider(
                (string) config('smartbarber.sms.twilio.account_sid'),
                (string) config('smartbarber.sms.twilio.auth_token'),
                (string) config('smartbarber.sms.twilio.messaging_service_sid'),
                (string) config('smartbarber.sms.twilio.from'),
            ));
            $this->app->singleton(OtpProvider::class, fn ($app) => new SmsOtpProvider($app->make(SmsProvider::class)));
        } else {
            $this->app->singleton(OtpProvider::class, LogOtpProvider::class);
            $this->app->singleton(SmsProvider::class, LogSmsProvider::class);
        }
        $this->app->singleton(PushProvider::class, LogPushProvider::class);
        $this->app->singleton(NotificationChannel::class, LogNotificationChannel::class);
        $this->app->singleton(PaymentGateway::class, FakePaymentGateway::class);
        $this->app->singleton(WhatsAppProvider::class, FakeWhatsAppProvider::class);
        $this->app->singleton(AiTextProvider::class, FakeAiTextProvider::class);
        $this->app->singleton(UsageMeter::class, DatabaseUsageMeter::class);
        $this->app->singletonIf(PlanLimits::class, UnlimitedPlanLimits::class);
        $this->app->singleton(StorageService::class, DiskStorageService::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // Slow-query log (Phase 15): every query at or above SLOW_QUERY_MS goes to the `slow_queries`
        // channel with the request path, so production regressions show up without a profiler.
        $slowMs = config('smartbarber.slow_query_ms');
        if (is_numeric($slowMs)) {
            DB::listen(function (QueryExecuted $q) use ($slowMs): void {
                if ($q->time >= (float) $slowMs) {
                    Log::channel('slow_queries')->warning('slow query', [
                        'ms' => $q->time, 'sql' => $q->sql, 'bindings' => $q->bindings,
                        'path' => app()->runningInConsole() ? 'console' : request()->method().' '.request()->path(),
                    ]);
                }
            });
        }

        Relation::enforceMorphMap([
            'user' => User::class,
            'customer_account' => CustomerAccount::class,
            'platform_admin' => PlatformAdmin::class,
            'salon' => Salon::class,
            'branch' => Branch::class,
            'salon_membership' => SalonMembership::class,
            'media' => Media::class,
        ]);

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Models live in App\Core and App\Modules; factories stay flat in database/factories.
        Factory::guessFactoryNamesUsing(fn (string $model) => 'Database\\Factories\\'.class_basename($model).'Factory');

        $this->configureRateLimits();
        $this->configureQueueTenancy();
    }

    private function configureRateLimits(): void
    {
        // Per user (or IP when signed out), plus a per-salon ceiling only when a salon is resolved:
        // anonymous traffic must never share one global bucket (Phase 15 audit, REL-01).
        RateLimiter::for('api', fn (Request $request) => array_filter([
            Limit::perMinute(120)->by('user:'.($request->user()?->getMorphClass() ?? 'guest').':'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
            Tenancy::id() !== null ? Limit::perMinute(600)->by('salon:'.Tenancy::id()) : null,
        ]));
        // Per IP and per account, so guessing one account's password from many IPs is slowed too (SEC-06).
        RateLimiter::for('login', fn (Request $request) => array_filter([
            Limit::perMinute(10)->by('login:'.$request->ip()),
            is_string($request->input('email')) && $request->input('email') !== '' ? Limit::perMinute(5)->by('login-account:'.mb_strtolower(trim($request->input('email')))) : null,
        ]));
        RateLimiter::for('otp', fn (Request $request) => Limit::perMinute(10)->by('otp:'.$request->ip()));
        RateLimiter::for('refresh', fn (Request $request) => Limit::perMinute(30)->by('refresh:'.$request->ip()));
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(600)->by('webhooks:'.$request->ip()));
        RateLimiter::for('passkit', fn (Request $request) => Limit::perMinute(120)->by('passkit:'.$request->ip()));
        RateLimiter::for('wallet-card', fn (Request $request) => Limit::perMinute(60)->by('wallet-card:'.$request->ip()));
        RateLimiter::for('nearby', fn (Request $request) => Limit::perMinute(30)->by('nearby:'.($request->user('customer')?->getAuthIdentifier() ?? $request->ip())));
    }

    /**
     * Queued jobs carry the dispatching salon and restore it before the job is unserialized,
     * so SerializesModels can load tenant models. A job without a salon fails closed (ADR-001).
     */
    private function configureQueueTenancy(): void
    {
        // Role memo never outlives a request or a queued job (PERF-03).
        Event::listen(JobProcessing::class, fn () => Access::forget());
        $this->app['events']->listen(RequestHandled::class, fn () => Access::forget());
        // A job that has used all its attempts is reported as critical (error reporting alerts on it).
        Queue::failing(fn (JobFailed $e) => Log::critical('Queued job failed permanently', [
            'job' => $e->job->resolveName(), 'queue' => $e->job->getQueue(), 'salon_id' => $e->job->payload()['salon_id'] ?? null, 'error' => $e->exception->getMessage(),
        ]));
        Queue::createPayloadUsing(fn () => ['salon_id' => Tenancy::id()]);

        // A stack keeps the outer tenant intact when jobs run synchronously inside a request.
        $stack = [];

        Event::listen(JobProcessing::class, function (JobProcessing $event) use (&$stack): void {
            $stack[] = [Tenancy::current(), Tenancy::membership()];
            $salonId = $event->job->payload()['salon_id'] ?? null;
            $salon = $salonId === null ? null : Tenancy::bypass(fn () => Salon::query()->find($salonId));
            $salon === null ? Tenancy::clear() : Tenancy::set($salon);
        });

        $restore = function () use (&$stack): void {
            [$salon, $membership] = array_pop($stack) ?? [null, null];
            $salon === null ? Tenancy::clear() : Tenancy::set($salon, $membership);
        };
        Event::listen(JobProcessed::class, $restore);
        Event::listen(JobExceptionOccurred::class, $restore);
    }
}
