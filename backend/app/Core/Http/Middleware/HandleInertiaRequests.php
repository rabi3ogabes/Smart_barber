<?php

namespace App\Core\Http\Middleware;

use App\Core\Authorization\Access;
use App\Core\Features\Feature;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Models\User;
use App\Core\Navigation\Menu;
use App\Core\Platform\Support\Console;
use App\Core\Tenancy\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

/**
 * Shared props. Permissions and features are for display only; the server enforces all.
 */
final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $salon = Tenancy::current();
        $user = $request->user();

        return [
            ...parent::share($request),
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            'appName' => config('app.name'),
            'consoleBase' => Console::isRequest($request) ? Console::base() : '',
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'salon' => $salon === null ? null : [
                'id' => $salon->public_id,
                'slug' => $salon->slug,
                'name' => $salon->getTranslation('name', $locale),
                'currency' => $salon->currency,
            ],
            'auth' => fn () => $this->auth($user, $request),
            // The bell: this user's unread notifications in this salon (Phase 11).
            'unreadNotifications' => fn () => $salon !== null && $user instanceof User
                ? DB::table('notifications')->where('salon_id', $salon->id)->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id)->whereNull('read_at')->count()
                : 0,
            // Subscription banner and support-access banner (Phase 14, ADR-019).
            'account' => fn () => $salon !== null && $user instanceof User ? $this->account($salon->id, $salon->status, $request) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function account(int $salonId, string $salonStatus, Request $request): array
    {
        $sub = DB::table('salon_subscriptions')->where('salon_id', $salonId)->orderByDesc('id')->first(['status', 'trial_ends_at', 'grace_ends_at', 'cancel_at_period_end', 'current_period_end']);
        $overdue = DB::table('platform_invoices')->where('salon_id', $salonId)->where('status', 'open')->orderBy('due_at')->first(['number', 'due_at', 'total_amount', 'currency']);
        $iso = fn (?string $t) => $t === null ? null : Carbon::parse($t, 'UTC')->toIso8601ZuluString();
        $impersonation = $request->hasSession() ? $request->session()->get('impersonation') : null;

        return [
            'status' => $sub->status ?? null,
            'readOnly' => $salonStatus === 'suspended',
            'trialEndsAt' => $sub !== null && $sub->status === 'trialing' ? $iso($sub->trial_ends_at) : null,
            'graceEndsAt' => $iso($sub->grace_ends_at ?? null),
            'endsAt' => $sub !== null && $sub->cancel_at_period_end ? $iso($sub->current_period_end) : null,
            'openInvoice' => $overdue === null ? null : ['number' => $overdue->number, 'dueAt' => $iso($overdue->due_at), 'overdue' => $overdue->due_at < now()->utc()->toDateTimeString()],
            'impersonation' => is_array($impersonation) ? ['admin' => $impersonation['admin'] ?? '', 'reason' => $impersonation['reason'] ?? ''] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function auth(mixed $user, Request $request): ?array
    {
        if ($user instanceof PlatformAdmin) {
            return ['type' => 'platform', 'user' => ['name' => $user->name, 'email' => $user->email]];
        }

        $salon = Tenancy::current();
        if (! $user instanceof User || $salon === null || Tenancy::membership() === null) {
            return $user instanceof User ? ['type' => 'staff', 'user' => ['name' => $user->name, 'email' => $user->email], 'permissions' => [], 'menu' => []] : null;
        }

        $branches = Access::visibleBranches($user);
        $current = $request->session()->get('branch_id');
        $currentBranch = $branches->firstWhere('public_id', $current) ?? $branches->first();

        return [
            'type' => 'staff',
            'user' => [
                'id' => $user->public_id,
                'name' => $user->name,
                'email' => $user->email,
                'two_factor_enabled' => $user->hasTwoFactorEnabled(),
            ],
            'roles' => Access::roles($user),
            'permissions' => Access::permissions($user),
            'features' => Feature::enabledFor($salon),
            'menu' => Menu::for($user, $salon),
            'branches' => $branches->map(fn ($b) => ['id' => $b->public_id, 'name' => $b->getTranslation('name', app()->getLocale())])->values(),
            'currentBranch' => $currentBranch?->public_id,
        ];
    }
}
