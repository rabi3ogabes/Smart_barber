<?php

namespace App\Modules\Billing\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog;
use App\Core\Contracts\NotificationChannel;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\PlatformAdmin;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Models\Impersonation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Super Admin support access (ADR-019). The admin gives a reason; a one-time link (5 minutes,
 * stored hashed) signs them in to the salon's dashboard as its owner for at most an hour. Every
 * step is in the audit log, every change made in the session carries impersonator_id, the owners
 * are notified, and the salon sees each session under Settings → Support access.
 */
final class SupportAccess
{
    public const LINK_MINUTES = 5;

    public const SESSION_MINUTES = 60;

    public function __construct(private readonly NotificationChannel $notify) {}

    /** @return array{impersonation: Impersonation, url: string} */
    public function start(Salon $salon, PlatformAdmin $admin, string $reason, ?string $ip): array
    {
        $owner = Tenancy::runAs($salon, fn () => User::query()
            ->whereHas('memberships', fn ($q) => $q->where('salon_id', $salon->id)->where('status', 'active'))->orderBy('id')->get()
            ->first(function (User $u) use ($salon) {
                Tenancy::set($salon, $u->membershipIn((int) $salon->id));

                return in_array(PermissionCatalog::OWNER, Access::roles($u), true);
            })) ?? throw new AppException(ErrorCode::NotFound);

        $token = Str::random(48);
        $imp = Impersonation::query()->forceCreate([
            'platform_admin_id' => $admin->id, 'salon_id' => $salon->id, 'user_id' => $owner->id, 'reason' => $reason,
            'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(self::LINK_MINUTES), 'ip' => $ip,
        ]);
        AuditLogger::record('support.access_requested', $imp, new: ['reason' => $reason, 'as' => $owner->email], salonId: $salon->id, actor: $admin);

        $url = 'http://'.$salon->slug.'.'.config('smartbarber.domain').'/support-access/'.$token;
        if (str_starts_with((string) config('app.url'), 'https://')) {
            $url = 'https://'.substr($url, 7);
        }

        return ['impersonation' => $imp, 'url' => $url];
    }

    /** Redeem the link on the salon's own subdomain. */
    public function redeem(Salon $salon, string $token, Request $request): Impersonation
    {
        return DB::transaction(function () use ($salon, $token, $request) {
            $imp = Impersonation::query()->where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            if ($imp === null || $imp->salon_id !== $salon->id || $imp->started_at !== null || $imp->expires_at->isPast()) {
                throw new AppException(ErrorCode::ImpersonationInvalid);
            }
            $imp->forceFill(['started_at' => now(), 'ip' => $request->ip()])->save();
            $admin = PlatformAdmin::query()->findOrFail($imp->platform_admin_id);
            $user = User::query()->findOrFail($imp->user_id);

            Auth::guard('web')->login($user);
            $request->session()->regenerate();
            $request->session()->put('impersonator_id', $admin->id);
            $request->session()->put('impersonation', ['id' => $imp->public_id, 'admin' => $admin->name, 'reason' => $imp->reason, 'started_at' => now()->timestamp]);

            AuditLogger::record('support.access_started', $imp, new: ['reason' => $imp->reason], salonId: $salon->id, actor: $user);
            $this->notify->notify($salon, 'security.support_access', ['admin' => $admin->name, 'user' => $user->name, 'reason' => $imp->reason, 'dedupe' => 'support:'.$imp->public_id]);

            return $imp;
        });
    }

    /** End the session (the admin's button, the hour running out, or signing out). */
    public function end(Request $request, string $why = 'ended'): void
    {
        $this->markEnded($request, $why);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /** Close the impersonation row for this session (also on an ordinary sign-out). */
    public function markEnded(Request $request, string $why): void
    {
        $data = $request->hasSession() ? $request->session()->get('impersonation') : null;
        if (! is_array($data)) {
            return;
        }
        $imp = Impersonation::query()->where('public_id', $data['id'] ?? '')->first();
        if ($imp !== null && $imp->ended_at === null) {
            $imp->forceFill(['ended_at' => now()])->save();
            AuditLogger::record('support.access_ended', $imp, new: ['why' => $why], salonId: $imp->salon_id);
        }
    }

    public static function expired(Request $request): bool
    {
        $data = $request->hasSession() ? $request->session()->get('impersonation') : null;

        return is_array($data) && now()->timestamp - (int) ($data['started_at'] ?? 0) > self::SESSION_MINUTES * 60;
    }
}
