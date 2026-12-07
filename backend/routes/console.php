<?php

use App\Core\Authorization\PermissionCatalog;
use App\Core\Authorization\SyncRolesAndPermissions;
use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Models\User;
use App\Core\Support\Preflight;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\AiStudio\Actions\PurgeExpiredOriginals;
use App\Modules\Analytics\Actions\AggregateRange;
use App\Modules\Analytics\Support\DateRange;
use App\Modules\Billing\Actions\CheckUsage;
use App\Modules\Billing\Actions\RunBilling;
use App\Modules\Billing\Support\FeatureSync;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customer\Actions\FindOrCreateCustomer;
use App\Modules\Loyalty\Actions\AdjustBalance;
use App\Modules\Loyalty\Actions\ExpireLoyalty;
use App\Modules\Loyalty\Actions\SaveProgram;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Marketing\Actions\DispatchCampaigns;
use App\Modules\Marketing\Actions\RunAutomationRules;
use App\Modules\Membership\Actions\RunRenewals;
use App\Modules\Nearby\Actions\SaveNearby;
use App\Modules\Notification\Actions\NotifyExpiringMemberships;
use App\Modules\Smart\Actions\ComputeCustomerInsights;
use App\Modules\Smart\Actions\SendRebookingReminders;
use App\Modules\Wallet\Actions\IssuePass;
use App\Modules\Wallet\Actions\SaveCardDesign;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Support\CardDesign;
use Database\Seeders\DemoSalonBuilder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('idempotency:prune', function (): void {
    $deleted = DB::table('idempotency_keys')->where('expires_at', '<=', now())->delete();
    $this->info("Pruned {$deleted} expired idempotency keys.");
})->purpose('Delete expired idempotency keys (24h TTL)');

Artisan::command('auth:prune-tokens', function (): void {
    $access = DB::table('personal_access_tokens')->where('expires_at', '<=', now()->subDay())->delete();
    $refresh = DB::table('refresh_tokens')->where('expires_at', '<=', now()->subDay())->delete();
    $otp = DB::table('otp_codes')->where('expires_at', '<=', now()->subDay())->delete();
    $this->info("Pruned {$access} access tokens, {$refresh} refresh tokens and {$otp} OTP codes.");
})->purpose('Delete expired tokens and OTP codes');

// A hosted demo salon (e.g. on a staging server): the same data as the local demo, but every
// account gets a strong random password, printed once. Refuses a slug that already exists.
Artisan::command('smartbarber:demo-salon {slug} {--en=Smart Barber} {--ar=سمارت باربر} {--branch-en=West Bay} {--branch-ar=فرع الخليج الغربي}', function (string $slug): int {
    if (Salon::query()->where('slug', $slug)->exists()) {
        $this->error("A salon with the slug [{$slug}] already exists.");

        return 1;
    }
    app(SyncRolesAndPermissions::class)();
    $accounts = (new DemoSalonBuilder)->build(
        ['slug' => $slug, 'ar' => (string) $this->option('ar'), 'en' => (string) $this->option('en'), 'branch_ar' => (string) $this->option('branch-ar'), 'branch_en' => (string) $this->option('branch-en')],
        fn (string $role) => "{$role}@{$slug}.demo",
        fn () => Str::password(16, symbols: false),
    );
    $this->table(['Role', 'Name', 'Email', 'Password'], array_map(fn ($a) => [$a['role'], $a['name'], $a['email'], $a['password']], $accounts));
    $this->warn('Passwords are shown once. Two-factor sign-in is optional unless TWO_FACTOR_REQUIRED_ROLES lists the role.');

    return 0;
})->purpose('Create a demo salon with random passwords (staging/demo servers)');

// Demo data for Phase 16 on a hosted demo salon: turns on the wallet and nearby add-ons (as a
// Super Admin override), saves the card design, switches nearby alerts on with a zone on the
// first branch, and creates a demo customer with a card and 3 stamps. Safe to run again: it
// reuses what is there. --admin-email also creates a Super Admin with a random password.
Artisan::command('smartbarber:demo-wallet {slug} {--phone=+97450000016} {--name=Demo Customer} {--admin-email=}', function (string $slug): int {
    $salon = Salon::query()->where('slug', $slug)->first();
    if ($salon === null) {
        $this->error("No salon with the slug [{$slug}]. Run smartbarber:demo-salon first.");

        return 1;
    }
    app(SyncRolesAndPermissions::class)();
    Tenancy::runAs($salon, function () {
        foreach ([Feature::LOYALTY, Feature::WALLET_CARDS, Feature::NEARBY_ALERTS] as $key) {
            SalonFeature::query()->updateOrCreate(['feature_key' => $key], ['enabled' => true, 'source' => FeatureSync::OVERRIDE]);
        }
    });

    $out = Tenancy::runAs($salon, function () use ($salon) {
        $owner = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'owner'))->orderBy('id')->first() ?? User::query()->orderBy('id')->firstOrFail();
        $program = LoyaltyProgram::query()->where('type', LoyaltyProgram::PUNCH_CARD)->where('is_active', true)->orderBy('id')->first();
        if ($program === null) {
            $haircut = Service::query()->get()->first(fn (Service $s) => $s->getTranslation('name', 'en') === 'Haircut') ?? Service::query()->orderBy('id')->firstOrFail();
            $program = app(SaveProgram::class)(null, [
                'type' => LoyaltyProgram::PUNCH_CARD, 'name' => ['ar' => 'اشترِ 5 واحصل على 1 مجاناً', 'en' => 'Buy 5, get 1 free'], 'is_active' => true,
                'rules' => ['required_count' => 5, 'eligible_service_ids' => [$haircut->id], 'reward_type' => 'free_service', 'reward_service_id' => $haircut->id, 'min_spend_amount' => 0, 'expiry_days' => 90],
            ]);
        }
        $card = WalletCardDesign::query()->where('program_id', $program->id)->first()
            ?? app(SaveCardDesign::class)($program, ['preset' => 'noir_gold', 'wordmark' => $salon->getTranslation('name', 'en')] + CardDesign::defaults(), [
                'en' => 'One stamp per paid haircut. Your 6th haircut is on us. Stamps expire after 90 days.',
                'ar' => 'ختم واحد لكل قصة مدفوعة. القصة السادسة علينا. تنتهي الأختام بعد 90 يوماً.',
            ], true);

        $branch = Branch::query()->orderBy('id')->firstOrFail();
        app(SaveNearby::class)->settings([
            'enabled' => true, 'max_per_day' => 1, 'max_per_week' => 2, 'min_gap_hours' => 24,
            'skip_if_booked_today' => true, 'skip_if_visited_days' => 3,
        ]);
        $zone = app(SaveNearby::class)->zone($branch, [
            'lat' => (float) ($branch->lat ?? 25.3260), 'lng' => (float) ($branch->lng ?? 51.5310), 'radius_m' => 1000,
            'title' => ['en' => 'Passing by? Your chair is ready', 'ar' => 'قريب منّا؟ كرسيك جاهز'],
            'body' => ['en' => 'You are close to the salon. Book a slot in two taps.', 'ar' => 'أنت قريب من الصالون. احجز موعدك بلمستين.'],
            'active_from' => '08:00:00', 'active_until' => '23:00:00', 'is_active' => true,
        ]);

        return ['owner' => $owner, 'card' => $card, 'program' => $program, 'zone' => $zone, 'branch' => $branch];
    });

    $phone = (string) $this->option('phone');
    $pass = Tenancy::runAs($salon, function () use ($phone, $out) {
        $customer = app(FindOrCreateCustomer::class)($phone, (string) $this->option('name'), 'dashboard', null, 'en');
        $pass = app(IssuePass::class)($customer, $out['card']);
        $account = LoyaltyAccount::query()->where('program_id', $out['program']->id)->where('customer_id', $customer->id)->first();
        if ($account === null || ($account->punches === 0 && LoyaltyTransaction::query()->where('program_id', $out['program']->id)->where('customer_id', $customer->id)->doesntExist())) {
            app(AdjustBalance::class)($out['program'], $customer, $out['owner'], 0, 3, 'Demo stamps');
        }

        return $pass->refresh();
    });

    $this->info('Wallet cards and nearby alerts are on for ['.$slug.'].');
    $this->table(['What', 'Value'], [
        ['Demo customer', (string) $this->option('name').' · '.$phone],
        ['Web card (any phone)', $pass->url()],
        ['Desk code (for the desk scan)', $pass->desk_code],
        ['Stamps', '3 of '.(int) ($out['program']->rules['required_count'] ?? 5)],
        ['Nearby zone', $out['branch']->getTranslation('name', 'en').' · '.$out['zone']->radius_m.' m · 08:00–23:00'],
    ]);

    $email = (string) $this->option('admin-email');
    if ($email !== '') {
        if (PlatformAdmin::query()->where('email', $email)->exists()) {
            $this->warn("Super Admin [{$email}] already exists; its password is unchanged.");
        } else {
            $password = Str::password(16, symbols: false);
            PlatformAdmin::query()->create(['name' => 'Super Admin', 'email' => $email, 'password' => $password]);
            $this->table(['Super Admin', 'Password'], [[$email, $password]]);
            $this->warn('The password is shown once.');
        }
    }

    return 0;
})->purpose('Turn on wallet cards and nearby alerts with demo data for a demo salon');

// Production configuration check, run by infra/deploy/deploy.sh before migrating (Phase 15).
Artisan::command('smartbarber:preflight', function (): int {
    $result = Preflight::check();
    foreach ($result['warnings'] as $warning) {
        $this->warn("warning: {$warning}");
    }
    foreach ($result['errors'] as $error) {
        $this->error("error: {$error}");
    }
    if ($result['errors'] !== []) {
        return 1;
    }
    $this->info('Preflight passed.');

    return 0;
})->purpose('Refuse a production release with development drivers or missing keys');

// Daily loyalty expiry and membership run (resume, renewals due, term roll-over, expiry), per
// salon with the feature on. Both are idempotent: a re-run the same day changes nothing.
Artisan::command('loyalty:expire', function (): void {
    foreach (Salon::query()->get() as $salon) {
        if (Feature::enabled($salon, Feature::LOYALTY)) {
            $r = Tenancy::runAs($salon, fn () => app(ExpireLoyalty::class)());
            $this->info("{$salon->slug}: {$r['points']} points and {$r['rewards']} rewards expired.");
        }
    }
})->purpose('Expire loyalty points (FIFO) and rewards past their date');

Artisan::command('memberships:run', function (): void {
    foreach (Salon::query()->get() as $salon) {
        if (Feature::enabled($salon, Feature::MEMBERSHIP)) {
            $r = Tenancy::runAs($salon, fn () => app(RunRenewals::class)());
            $this->info("{$salon->slug}: {$r['resumed']} resumed, {$r['due']} renewals due, {$r['rolled']} new terms, {$r['ended']} ended.");
        }
    }
})->purpose('Resume paused memberships, bill renewals, roll terms and expire lapsed memberships');

Artisan::command('ai-studio:purge', function (): void {
    $total = 0;
    foreach (Salon::query()->get() as $salon) {
        $total += Tenancy::runAs($salon, fn () => app(PurgeExpiredOriginals::class)());
    }
    $this->info("Purged {$total} AI Studio originals past their retention date.");
})->purpose('Delete AI Studio original photos older than each salon’s retention setting');

Artisan::command('smart:insights', function (): void {
    foreach (Salon::query()->get() as $salon) {
        if (Feature::enabled($salon, Feature::REBOOKING)) {
            $r = Tenancy::runAs($salon, fn () => app(ComputeCustomerInsights::class)($salon));
            $this->info("{$salon->slug}: {$r['computed']} predictions, {$r['removed']} removed.");
        }
    }
})->purpose('Recompute each customer’s usual gap between visits and predicted next visit');

Artisan::command('smart:rebooking-reminders', function (): void {
    foreach (Salon::query()->get() as $salon) {
        if (Feature::enabled($salon, Feature::REBOOKING)) {
            $sent = Tenancy::runAs($salon, fn () => app(SendRebookingReminders::class)($salon));
            $this->info("{$salon->slug}: {$sent} reminders sent.");
        }
    }
})->purpose('Send due rebooking reminders (outside each salon’s quiet hours, within the cap)');

Artisan::command('notifications:membership-expiring', function (): void {
    $total = 0;
    foreach (Salon::query()->get() as $salon) {
        if (Feature::enabled($salon, Feature::MEMBERSHIP)) {
            $total += Tenancy::runAs($salon, fn () => app(NotifyExpiringMemberships::class)($salon));
        }
    }
    $this->info("{$total} memberships ending soon notified.");
})->purpose('Tell customers whose membership will not renew that it ends in 3 days');

Artisan::command('marketing:dispatch', function (): void {
    foreach (Salon::query()->get() as $salon) {
        if (Feature::enabled($salon, Feature::MARKETING)) {
            Tenancy::runAs($salon, fn () => app(DispatchCampaigns::class)($salon));
        }
    }
})->purpose('Start sending approved campaigns that are due');

Artisan::command('marketing:automations', function (): void {
    foreach (Salon::query()->get() as $salon) {
        if (Feature::enabled($salon, Feature::MARKETING)) {
            $n = Tenancy::runAs($salon, fn () => app(RunAutomationRules::class)());
            $this->info("{$salon->slug}: {$n} automated campaigns.");
        }
    }
})->purpose('Turn approved automation rules (reactivation) into today’s campaigns');

Artisan::command('analytics:aggregate {--from= : first local date (Y-m-d)} {--to= : last local date (Y-m-d)} {--salon= : one salon slug}', function (): void {
    $salons = Salon::query()->when($this->option('salon'), fn ($q, $slug) => $q->where('slug', $slug))->get();
    foreach ($salons as $salon) {
        $tz = $salon->timezone ?: 'Asia/Qatar';
        $today = now($tz)->toDateString();
        // Default: yesterday (to settle late changes) and today (so "today" tiles stay fresh).
        $range = DateRange::of($this->option('from') ?: now($tz)->subDay()->toDateString(), $this->option('to') ?: $today);
        $rows = app(AggregateRange::class)($salon, $range);
        $this->info("{$salon->slug}: {$range->from} … {$range->to}, {$rows} rows.");
    }
})->purpose('Rebuild the daily analytics aggregates (default: yesterday and today)');

Artisan::command('billing:run', function (): void {
    $r = app(RunBilling::class)();
    $this->info("{$r['rolled']} periods rolled, {$r['trial_reminders']} trial reminders, {$r['reminders']} overdue reminders, {$r['grace']} into grace, {$r['suspended']} suspended.");
})->purpose('Renew subscriptions, end trials and cancellations, and run dunning on overdue platform invoices');

Artisan::command('billing:usage-check', function (): void {
    $this->info(app(CheckUsage::class)().' usage alerts sent.');
})->purpose('Warn salon owners at 80% and 100% of their plan limits (once per meter and month)');

// Retention (Phase 15 audit, DATA-05): message logs older than 13 months and read in-app
// notifications older than 6 months are deleted. Financial records and the audit log are kept.
Artisan::command('notifications:prune {--log-days=400} {--inbox-days=180}', function (): void {
    $logs = DB::table('notification_logs')->where('created_at', '<', now()->subDays((int) $this->option('log-days')))->delete();
    $inbox = DB::table('notifications')->whereNotNull('read_at')->where('read_at', '<', now()->subDays((int) $this->option('inbox-days')))->delete();
    $this->info("Pruned {$logs} message logs and {$inbox} read notifications.");
})->purpose('Delete old message logs and read in-app notifications (retention)');

// Phase 15 audit: the route × role matrix as a readable document (docs/audit/route-matrix.md). The
// structural guarantees behind it are tested in tests/Feature/Security.
Artisan::command('audit:route-matrix {--out=../docs/audit/route-matrix.md}', function (): void {
    $roles = PermissionCatalog::ROLES;
    $short = ['owner' => 'OW', 'general_manager' => 'GM', 'branch_manager' => 'BM', 'receptionist' => 'RC', 'barber' => 'BR', 'accountant' => 'AC', 'marketing_manager' => 'MM', 'inventory_manager' => 'IM'];
    $rows = ['dashboard' => [], 'console' => [], 'staff' => [], 'customer' => [], 'public' => []];
    foreach (Route::getRoutes()->getRoutes() as $r) {
        $mw = array_values(array_filter($r->gatherMiddleware(), 'is_string'));
        $has = fn (string $p) => collect($mw)->contains(fn ($m) => str_starts_with($m, $p));
        $can = collect($mw)->first(fn ($m) => str_starts_with($m, 'can:'));
        $feature = collect($mw)->first(fn ($m) => str_starts_with($m, 'feature:'));
        $uri = $r->uri();
        if (str_starts_with($uri, '_') || str_starts_with($uri, 'horizon') || str_starts_with($uri, 'docs/') || str_starts_with($uri, 'storage/') || str_starts_with($uri, 'media/')) {
            continue;
        }
        $group = match (true) {
            ($r->getDomain() ?? '') === '{salon_slug}.'.config('smartbarber.domain') && $has('auth:web') => 'dashboard',
            ($r->getDomain() ?? '') === config('smartbarber.admin_subdomain').'.'.config('smartbarber.domain') && $has('auth:platform') => 'console',
            str_starts_with($uri, 'api/v1/staff/') && $has('auth:staff') => 'staff',
            str_starts_with($uri, 'api/v1/customer/') && $has('auth:customer') => 'customer',
            default => 'public',
        };
        $who = match ($group) {
            'console' => 'platform admin (2FA)',
            'customer' => 'the signed-in customer (own data)',
            'public' => $has('signed') ? 'signed URL' : ($has('throttle') ? 'anyone (rate limited)' : 'anyone'),
            default => $can === null ? 'checked in controller' : implode(' ', array_map(function ($role) use ($can, $short) {
                $scope = PermissionCatalog::scope($role, substr($can, 4));

                return $scope === null ? '' : $short[$role].($scope === 'all' ? '' : '('.$scope[0].')');
            }, $roles)),
        };
        $rows[$group][] = sprintf('| %s | `%s` | %s | %s | %s |', implode(',', array_diff($r->methods(), ['HEAD'])), $uri, $can === null ? '—' : '`'.substr($can, 4).'`',
            trim(preg_replace('/\s+/', ' ', $who)), ($feature ? '`'.substr($feature, 8).'` ' : '').($has('idempotent') ? 'idempotent ' : '').($has('tenant.writable') ? 'read-only when suspended' : ''));
    }
    $out = "# Route × role matrix\n\nGenerated by `php artisan audit:route-matrix` (Phase 15). Roles: OW owner, GM general manager, BM branch manager, RC receptionist, BR barber, AC accountant, MM marketing manager, IM inventory manager; (b) = their branches only, (o) = their own records only. \"Checked in controller\" routes are covered by `tests/Feature/Security/ZeroPermissionCrawlTest` and `CrossSalonCrawlTest`.\n";
    foreach ($rows as $group => $lines) {
        $out .= "\n## ".ucfirst($group).' ('.count($lines).")\n\n| Method | Path | Permission | Who | Notes |\n|---|---|---|---|---|\n".implode("\n", $lines)."\n";
    }
    @mkdir(dirname(base_path($this->option('out'))), 0775, true);
    file_put_contents(base_path($this->option('out')), $out);
    $this->info('Wrote '.array_sum(array_map('count', $rows)).' routes.');
})->purpose('Write the route × role matrix (docs/audit/route-matrix.md)');

Schedule::command('notifications:prune')->dailyAt('04:20')->onOneServer();
Schedule::command('billing:run')->dailyAt('03:10')->onOneServer()->withoutOverlapping();
Schedule::command('billing:usage-check')->hourlyAt(25)->onOneServer();
Schedule::command('analytics:aggregate')->everyFifteenMinutes()->withoutOverlapping()->onOneServer()
    ->pingOnSuccessIf(filled(config('smartbarber.scheduler_heartbeat_url')), (string) config('smartbarber.scheduler_heartbeat_url'));
Schedule::command('idempotency:prune')->hourly()->onOneServer();
Schedule::command('auth:prune-tokens')->daily()->onOneServer();
Schedule::command('horizon:snapshot')->everyFiveMinutes()->onOneServer();
Schedule::command('memberships:run')->dailyAt('00:20')->onOneServer();
Schedule::command('loyalty:expire')->dailyAt('00:40')->onOneServer();
Schedule::command('ai-studio:purge')->dailyAt('01:10')->onOneServer();
Schedule::command('smart:insights')->dailyAt('02:10')->onOneServer();
Schedule::command('smart:rebooking-reminders')->hourlyAt(15)->onOneServer();
Schedule::command('notifications:membership-expiring')->dailyAt('10:05')->onOneServer();
Schedule::command('marketing:dispatch')->everyMinute()->onOneServer()->withoutOverlapping();
Schedule::command('marketing:automations')->dailyAt('11:05')->onOneServer();
