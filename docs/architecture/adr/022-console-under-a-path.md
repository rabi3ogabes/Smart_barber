# ADR-022 — Super Admin console under a path on demo hosts

Status: accepted

## Context
The console answers only on its own host, `{APP_ADMIN_SUBDOMAIN}.{APP_DOMAIN}` (ADR-019). The
hosted demo runs at `barbers.athardesign.qa`, while `athardesign.qa` is a different website on
the same server. A console host there needs its own DNS record, a domain on the hosting panel
and HTTPS before anyone can sign in. The owner asked to use a single address for everything:
`barbers.athardesign.qa` for the salon and `barbers.athardesign.qa/admin` for the Super Admin.

## Decision
`App\Core\Platform\Support\Console` decides where the console lives:
- **Host mode (default, production):** `admin.{domain}`, unchanged.
- **Path mode:** the console routes are bound to APP_URL's host under the prefix `/admin`.
  Path mode turns on in either case:
  - `APP_ADMIN_PATH` is set (any path).
  - APP_URL is a subdomain of `APP_DOMAIN` other than the console host (a demo such as
    `barbers.example.com`). This case needs no setting.

The console group is registered before the salon wildcard, so `/admin/*` never reaches the
salon routes, while every other path on that host stays the salon dashboard.

Everything that used to assume the console's own host now asks `Console`:
- The guest and signed-in redirects.
- The landing page after sign-in.
- The "end support access" link.
- The route matrix.
- The Vue console pages, through `consoleBase` (shared by Inertia) and `useConsoleUrl()`. The
  shared sign-in screens use it as well; it is `''` on salon pages.

## Consequences
- In path mode the salon dashboard and the console share one session cookie. The guards stay
  separate (`web` vs `platform`), and 2FA is still mandatory for the console. Signing out of one
  invalidates the session for both. This is acceptable on a demo host.
- Production keeps host mode: there APP_URL is the root domain, which is not a subdomain.
- Tests cover path mode: sign-in, 2FA, console pages, and the salon dashboard beside it
  (`tests/Feature/Auth/ConsolePathModeTest.php`).
