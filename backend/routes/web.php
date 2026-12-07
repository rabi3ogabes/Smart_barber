<?php

use App\Core\Audit\Http\AuditLogController;
use App\Core\Identity\Http\Controllers\Web\DevComponentsController;
use App\Core\Identity\Http\Controllers\Web\PasswordResetController;
use App\Core\Identity\Http\Controllers\Web\PreferencesController;
use App\Core\Identity\Http\Controllers\Web\StaffSessionController;
use App\Core\Platform\Http\Controllers\PlatformSessionController;
use App\Core\Platform\Support\Console;
use App\Modules\Billing\Http\Controllers\Web\SupportAccessController;
use App\Modules\Billing\Http\Middleware\ExpireSupportSession;
use App\Modules\Marketing\Http\Controllers\Web\ClickController;
use App\Modules\Pos\Http\Controllers\Web\PublicInvoiceController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

$domain = config('smartbarber.domain');
$adminHost = Console::host();
$adminPath = Console::path() ?? '';

/*
| Super Admin console — admin.{domain}, or {APP_URL host}/admin in path mode (Console). Registered
| before the salon wildcard so "admin" never resolves as a salon slug (it is also a reserved slug).
*/
Route::domain($adminHost)->prefix($adminPath)->name('platform.')->group(function (): void {
    Route::middleware('guest:platform')->group(function (): void {
        Route::get('login', [PlatformSessionController::class, 'showLogin'])->name('login');
        Route::post('login', [PlatformSessionController::class, 'login'])->middleware('throttle:login')->name('login.store');
        Route::get('two-factor/challenge', [PlatformSessionController::class, 'showChallenge'])->name('two-factor.challenge');
        Route::post('two-factor/challenge', [PlatformSessionController::class, 'challenge'])->middleware('throttle:login');
    });

    Route::middleware('auth:platform')->group(function (): void {
        Route::get('two-factor/setup', [PlatformSessionController::class, 'showSetup'])->name('two-factor.setup');
        Route::post('two-factor/setup', [PlatformSessionController::class, 'confirmSetup'])->name('two-factor.confirm');
        Route::delete('two-factor', [PlatformSessionController::class, 'disable'])->middleware('throttle:login')->name('two-factor.disable');
        Route::post('logout', [PlatformSessionController::class, 'logout'])->name('logout');
        Route::post('locale', [PreferencesController::class, 'locale'])->name('locale');

        Route::middleware('two-factor.enrolled:platform.two-factor.setup')->group(function (): void {
            require base_path('app/Modules/Billing/routes/admin.php');
            require base_path('app/Modules/Wallet/routes/admin.php');
        });
    });
});

/*
| The app's own host (APP_URL), when it is not the root domain — e.g. a demo served at
| barbers.example.com while example.com is another site. Card links are built from APP_URL, so
| the public card must answer there too. Registered before the salon wildcard so it wins.
*/
$appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
if (is_string($appHost) && $appHost !== $domain && ($appHost !== $adminHost || $adminPath !== '')) {
    Route::domain($appHost)->name('app_host.')->group(function (): void {
        require base_path('app/Modules/Wallet/routes/public.php');
    });
}

/*
| Salon dashboard — {slug}.{domain}. The tenant comes from the subdomain only (ADR-001).
*/
Route::domain('{salon_slug}.'.$domain)
    ->where(['salon_slug' => '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?'])
    ->middleware('tenant.subdomain')
    ->group(function (): void {
        Route::post('locale', [PreferencesController::class, 'locale'])->name('locale');
        require base_path('app/Modules/Staff/routes/public.php');

        Route::middleware('guest:web')->group(function (): void {
            Route::get('login', [StaffSessionController::class, 'showLogin'])->name('login');
            Route::post('login', [StaffSessionController::class, 'login'])->middleware('throttle:login')->name('login.store');
            Route::get('two-factor/challenge', [StaffSessionController::class, 'showChallenge'])->name('two-factor.challenge');
            Route::post('two-factor/challenge', [StaffSessionController::class, 'challenge'])->middleware('throttle:login');
            Route::get('forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
            Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:login')->name('password.email');
            Route::get('reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
            Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:login')->name('password.update');
        });

        // Support access (ADR-019): the Super Admin's one-time link signs in as the owner.
        Route::get('support-access/{token}', [SupportAccessController::class, 'redeem'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:login')->name('support-access.redeem');

        Route::middleware(['auth:web', 'tenant.member', 'tenant.writable', ExpireSupportSession::class])->group(function (): void {
            Route::post('logout', [StaffSessionController::class, 'logout'])->name('logout');
            Route::get('two-factor/setup', [StaffSessionController::class, 'showSetup'])->name('two-factor.setup');
            Route::post('two-factor/setup', [StaffSessionController::class, 'confirmSetup'])->name('two-factor.confirm');
            Route::delete('two-factor', [StaffSessionController::class, 'disable'])->middleware('throttle:login')->name('two-factor.disable');

            Route::middleware('two-factor.enrolled')->group(function (): void {
                Route::post('branch', [PreferencesController::class, 'branch'])->name('branch.switch');
                Route::get('dev/components', DevComponentsController::class)->name('dev.components');
                Route::get('audit-log', AuditLogController::class)->middleware('can:audit_log.view')->name('audit-log');

                // Module routes (modules.md): each module owns its dashboard routes.
                require base_path('app/Modules/Salon/routes/web.php');
                require base_path('app/Modules/Staff/routes/web.php');
                require base_path('app/Modules/Catalog/routes/web.php');
                require base_path('app/Modules/Customer/routes/web.php');
                require base_path('app/Modules/Booking/routes/web.php');
                require base_path('app/Modules/Inventory/routes/web.php');
                require base_path('app/Modules/Pos/routes/web.php');
                require base_path('app/Modules/Membership/routes/web.php');
                require base_path('app/Modules/Loyalty/routes/web.php');
                require base_path('app/Modules/Wallet/routes/web.php');
                require base_path('app/Modules/Nearby/routes/web.php');
                require base_path('app/Modules/AiStudio/routes/web.php');
                require base_path('app/Modules/Smart/routes/web.php');
                require base_path('app/Modules/Marketing/routes/web.php');
                require base_path('app/Modules/Notification/routes/web.php');
                require base_path('app/Modules/Analytics/routes/web.php');
                require base_path('app/Modules/Assistant/routes/web.php');
                require base_path('app/Modules/Commission/routes/web.php');
                require base_path('app/Modules/Billing/routes/web.php');
            });
        });
    });

/*
| Root domain: a neutral entry page. Salons are reached through their own subdomain.
*/
Route::domain($domain)->group(function (): void {
    Route::get('/', fn () => Inertia::render('Welcome'))->name('welcome');

    // Public wallet cards (Phase 16): any phone, Apple / Google Wallet downloads.
    require base_path('app/Modules/Wallet/routes/public.php');

    // Tracked campaign links (Phase 11): record the click, open the salon in the app.
    Route::get('c/{token}', ClickController::class)->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:60,1')->name('marketing.click');

    // Signed, expiring invoice links (email, WhatsApp, QR, customer app) — Phase 6.
    Route::middleware('signed')->prefix('i/{invoice}')->name('invoices.public')->group(function (): void {
        Route::get('/', [PublicInvoiceController::class, 'show']);
        Route::get('receipt', [PublicInvoiceController::class, 'receipt'])->name('.receipt');
        Route::get('pdf', [PublicInvoiceController::class, 'pdf'])->name('.pdf');
    });
});
