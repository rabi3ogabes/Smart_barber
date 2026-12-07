<?php

namespace App\Core\Identity\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Whether two-factor sign-in is mandatory, as the Super Admin set it (ADR-023).
 *
 * Two platform settings, edited in Super Admin → Settings → Security:
 * - `security.require_two_factor_salon`: salon owners and general managers must enrol.
 * - `security.require_two_factor_platform`: Super Admins must enrol.
 *
 * A setting nobody has saved yet follows the server's env (TWO_FACTOR_REQUIRED_ROLES,
 * PLATFORM_TWO_FACTOR_REQUIRED), so an install that never opens the page behaves as before.
 *
 * The values live in `platform_settings`, the same table and cache keys as the Billing module's
 * PlatformSettings, which writes them and clears the cache; Core reads them here so it does not
 * depend on a module.
 */
final class TwoFactorPolicy
{
    public const SALON = 'security.require_two_factor_salon';

    public const PLATFORM = 'security.require_two_factor_platform';

    /** The salon roles that must enrol when the switch is on and the env names none. */
    public const DEFAULT_ROLES = ['owner', 'general_manager'];

    /** @return list<string> salon roles that must use two-factor; empty = optional for everyone */
    public static function salonRoles(): array
    {
        /** @var list<string> $env */
        $env = config('smartbarber.two_factor_required_roles');
        $stored = self::stored(self::SALON);

        return match ($stored) {
            null => $env,
            true => $env !== [] ? $env : self::DEFAULT_ROLES,
            default => [],
        };
    }

    public static function salonRequired(): bool
    {
        return self::salonRoles() !== [];
    }

    public static function platformRequired(): bool
    {
        $stored = self::stored(self::PLATFORM);

        return $stored ?? (bool) config('smartbarber.platform_two_factor_required');
    }

    private static function stored(string $key): ?bool
    {
        $raw = Cache::remember("platform-setting:{$key}", 300, fn () => DB::table('platform_settings')->where('key', $key)->value('value'));
        if ($raw === null) {
            return null;
        }
        $value = json_decode((string) $raw, true);

        return is_bool($value) ? $value : null;
    }
}
