# ADR-023 — The Super Admin decides whether two-factor is mandatory

Status: accepted

## Context
Two-factor sign-in was mandatory for salon owners, general managers and every Super Admin. A
later change made it optional by default, with the rule set by server env
(`TWO_FACTOR_REQUIRED_ROLES`, `PLATFORM_TWO_FACTOR_REQUIRED`). Changing env means a redeploy. The
owner asked for an on/off switch the Super Admin controls, without a deploy.

## Decision
- Two platform settings, edited in **Super Admin → Settings → Sign-in security**:
  - `security.require_two_factor_salon`: when on, salon owners and general managers must enrol.
    The roles are the ones the env names, or owner + general manager if it names none.
  - `security.require_two_factor_platform`: when on, every Super Admin must enrol.
- A setting nobody has saved yet follows the env. An install that never opens the page behaves
  exactly as before.
- `App\Core\Identity\Support\TwoFactorPolicy` reads the settings. It lives in Core and reads the
  `platform_settings` table directly, under the same cache keys the Billing module's
  `PlatformSettings` writes and clears. This keeps the rule that Core does not depend on modules.
- `User::requiresTwoFactor()` and `PlatformAdmin::requiresTwoFactor()` ask the policy, so the
  existing `two-factor.enrolled` middleware, the sign-in flow and the staff app all follow it.
- When two-factor is optional, people can still turn it on for themselves. They can also turn it
  off, from the same "Two-factor sign-in" page (`DELETE /two-factor`, in both the dashboard and
  the console). Turning it off needs the account password and a current code (or a recovery
  code). Five wrong tries lock it for five minutes. While a switch requires two-factor for that
  person, it cannot be turned off.
- Every change is audited: `platform.security_updated` (old and new values, the Super Admin) and
  `auth.two_factor_disabled`.

## Consequences
- Turning a switch on takes effect at each person's next request. Anyone without two-factor is
  sent to set it up before they can continue.
- Turning a switch off does not remove anyone's two-factor. Each person decides for themselves.
- The settings are cached for five minutes per process, but saving clears the cache. A server
  with several app nodes on separate caches would see the change within five minutes.
