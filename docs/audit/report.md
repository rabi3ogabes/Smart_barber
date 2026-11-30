# Phase 15 audit report

**Scope:** the whole platform as of 2026-11-29:
- Laravel API and dashboard.
- Super Admin console.
- Customer and staff apps.
- Shared packages.
- Infrastructure.

**Method:** auditor first, engineer second. Each finding was reproduced (test, query plan, measurement or code reading) before it was fixed, and every fix has a test or a measurement that would catch it coming back.

**Severity:**
- **Critical** — a launch blocker, or loss of data or money.
- **High** — exploitable, or a serious privacy, reliability or store-rejection risk.
- **Medium** — real weakness with limited impact.
- **Low** — hardening.

**Status:** **Fixed** (in Phase 15, with evidence), **Accepted** (risk understood; reason given), **Open** (outside the code; owner in the go-live checklist).

## Summary

| Severity | Found | Fixed | Accepted | Open |
|---|---|---|---|---|
| Critical | 1 | 1 | 0 | 0 |
| High | 10 | 10 | 0 | 0 |
| Medium | 15 | 14 | 1 | 0 |
| Low | 11 | 8 | 3 | 0 |

All critical and high findings are fixed. The things that cannot be done from code (store accounts, real keys, signing keys, DNS, the first production restore drill) are listed in `docs/release/go-live-checklist.md`. IDs match the comments at each fix in the code (search the repository for the ID).

## Critical

| ID | Finding | Evidence | Fix | Status |
|---|---|---|---|---|
| REL-05 | **No real SMS sender.** Sign-in codes only went to the log, so no customer could sign in on production. Staff SMS invitations had the same problem. | `CoreServiceProvider` bound `OtpProvider` and `SmsProvider` only to log drivers. | `TwilioSmsProvider` (Messages API, queued, retried) and `SmsOtpProvider` (ar/en text), chosen by `SMS_PROVIDER=twilio`. New `smartbarber:preflight` refuses log/fake drivers and missing keys in production; `deploy.sh` runs it before migrating. Tests: `tests/Feature/Release/TwilioSmsTest.php`, `PreflightTest.php`. | Fixed |

## High

| ID | Finding | Evidence | Fix | Status |
|---|---|---|---|---|
| SEC-05 | **No Content-Security-Policy or security headers** on dashboard, console or API. An injected script would run freely; the pages could be framed (clickjacking). | No CSP, `X-Frame-Options` or `nosniff` in responses. | `SecurityHeaders` middleware (global): nonce-based `script-src`, `frame-ancestors 'none'`, `object-src 'none'`, `base-uri`/`form-action 'self'`, S3/CDN images, Reverb `connect-src`; API `default-src 'none'`; HSTS on HTTPS; nosniff, referrer policy, permissions policy. Test: `SecurityHeadersTest`. | Fixed |
| REL-01 | **One shared rate-limit bucket for all anonymous API traffic.** One client could exhaust the limit for every signed-out user (salon pages, OTP requests). | `api` limiter keyed anonymous traffic on the salon id, which is null without a tenant. | Anonymous traffic is limited per IP; the salon ceiling applies only once a tenant is resolved. App-config and WhatsApp verify got throttles. Tests: `RateLimitTest`; `RouteInventoryTest` (every API route throttled). | Fixed |
| DATA-02 | **Account deletion left face photos, haircut photos and notes**: AI Hair Studio sessions and generated images, hair-history photos and notes, favourite styles, recommendations. | `CustomerAnonymising` had listeners only in Customer and Booking. | Erasure listeners in HairHistory and AiStudio delete files and rows. Test: `AccountErasureTest` (files gone from disk, rows cleared). | Fixed |
| REL-02 | **Single-attempt jobs on things that must happen**: account erasure, WhatsApp STOP opt-outs, booking reminders, avatar resize, invoice and invitation mail. One transient error meant the work was silently lost. | `$tries` defaulted to 1. | `$tries=5`, backoff `[10, 60, 300, 900]`. `Queue::failing` logs `critical` (goes to Sentry). | Fixed |
| PERF-01 | **Sales report took 5–12 s** on a year of data (every order line loaded into PHP). | Perf DB (870 k rows): 5,011 ms. | Aggregation in SQL with an explicit `salon_id`. Parity test against the old algorithm: `SalesReportParityTest`. Now 474 ms. | Fixed |
| MOB-01 | **No crash handling in either app.** Errors went nowhere; release builds showed the red error screen. | No `FlutterError.onError` or zone guard. | `runGuarded` in `sb_core`: Flutter, platform and zone errors go to `CrashReporter`, which is Sentry when `SENTRY_DSN` is set (PII off, no screenshots). Release builds draw a broken widget as empty space. Test: `crash_guard_test.dart`. | Fixed |
| STORE-01 | **Release builds were signed with the debug key.** They can't be uploaded, and a debug-signed APK could leak to users. | Release build type used `signingConfigs.debug`. | Release signing from a git-ignored `key.properties`. A release build without it fails with a clear message (`ALLOW_DEBUG_SIGNING=true` for local smoke tests only). Verified offline with `assembleRelease`. | Fixed |
| STORE-02 | **iOS: no privacy manifest and no photo-library usage string.** The image picker crashes without the string, and App Review rejects both. | `Info.plist` lacked `NSPhotoLibraryUsageDescription`; no `PrivacyInfo.xcprivacy`. | Manifests for both apps (no tracking; collected types; required-reason APIs), specific usage strings, files registered in the Xcode projects. | Fixed |
| STORE-03 | **No way for App Review to sign in** to an SMS-OTP app (guideline 2.1 rejection). | — | Config-gated review phone with a fixed code and no SMS (`OTP_REVIEW_PHONE`/`OTP_REVIEW_CODE`; both required, six digits). Preflight warns while it is on. Tests in `CustomerOtpTest`. | Fixed |
| OPS-01 | **No deploy, rollback, backup or monitoring defined.** | The repository had no infra or CI. | `infra/`: Nginx, Supervisor, cron, zero-downtime deploy with automatic switch-back, rollback, encrypted backups with a 30-day lifecycle. `.github/workflows`: CI on PRs, staging on main, production on tags with an expand-only check. Sentry for Laravel; uptime and heartbeat plan. Restore drill: 130 tables and 870,834 rows restored in 56 s with identical checksums. | Fixed |

## Medium

| ID | Finding | Fix / reason | Status |
|---|---|---|---|
| SEC-06 | Logins were limited per IP only, so a password spray against one account from many IPs went unthrottled. | Adds a per-account limit of 5/min. Test: `RateLimitTest`. | Fixed |
| SEC-08 | Horizon answered on every host, guarded only by the default gate. | Bound to the admin host; authorised for platform admins who have completed 2FA. Test: `SecurityHeadersTest`. | Fixed |
| SEC-04 | `KpiQuery::inactiveCount` joined customers without `salon_id`. It was safe through the booking filter, but one refactor away from a cross-tenant count. | The join adds `customers.salon_id`. | Fixed |
| DATA-03 | Message contents survived account deletion: notification variables and text, and the in-app inbox. | Erasure clears log variables and text, and deletes inbox rows. | Fixed |
| DATA-04 | Photos kept EXIF (GPS, device, time). | PII uploads are re-encoded with GD (orientation applied, metadata dropped). Test: `UploadSanitizingTest`. | Fixed |
| DATA-05 | Notification logs and the read inbox were kept forever. | `notifications:prune` (daily, `onOneServer`): logs after 13 months, read inbox after 6. See `pii-map.md`. | Fixed |
| DATA-06 | Booking staff notes survived account deletion. | Cleared by the Booking erasure listener. | Fixed |
| REL-03 | Payment idempotency under a retry storm was never tested under real concurrency. | `PaymentRetryStormTest`: 8 + 4 parallel OS processes with one Idempotency-Key produce exactly one payment and one completion. **No bug found**; recorded as verified. | Fixed (verified) |
| REL-04 | Apps missed realtime events during a Reverb disconnect, so the calendar or queue stayed stale until a manual refresh. | `RealtimeClient` emits `connection.restored`; staff and customer providers refetch. Test: `realtime_client_test.dart`. | Fixed |
| PERF-02 | The staff "visible bookings" query scanned all history. | Lower bound on `starts_at`. | Fixed |
| PERF-03 | N+1: role lookups repeated for every permission check (dozens of queries per page). | `Access::roles` memoised per user and team; reset on role change, per request and per job. | Fixed |
| PERF-04 | Missing indexes for dashboard, bookings, reports and billing queries (filesorts and range scans on large tables). | Five composite indexes (migration `2026_12_11_000100`); EXPLAIN of the 20 heaviest queries in `explain.md`. Dashboard 1,267 → 168 ms, bookings 1,394 → 294 ms, reports 1,104 → 182 ms, billing 555 → 384 ms. | Fixed |
| MOB-03 | 200 % text in Arabic overflowed on home (popular services strip) and in loading skeletons. | Strip sized with `textScaler`; the skeleton list clips instead of overflowing. Sweeps at 200 % Arabic on a 360×740 phone: customer 13 routes, staff 9 routes (`accessibility_sweep_test.dart`), with tap-target guidelines. | Fixed |
| MOB-04 | Light-theme contrast was below WCAG AA (4.5:1): accent text 2.76, text on gold buttons 2.53, warning 3.64, success 4.35. | Tokens darkened (accent `#7E6536`, warning `#8F5E18`, success `#2E7A59`) and regenerated for CSS and Dart; `contrast_test.dart` checks every text/background pair. **Visible change:** the gold is deeper. | Fixed |
| MOB-02 | Startup time on devices was not measured (no device or simulator here). | Sentry Flutter traces 5 % of app starts in the field. Target: cold start under 2 s on a mid-range Android; check in the first week. | Accepted |

## Low

| ID | Finding | Fix / reason | Status |
|---|---|---|---|
| SEC-07 | WhatsApp template sync followed `paging.next` to any host (SSRF if the Graph response were spoofed). | Only `https://graph.facebook.com` is followed. | Fixed |
| SEC-09 | POS settings were readable by every member. They hold no secrets, but this was more access than needed. | Requires `payment_method.manage` or `salon.settings.view`. | Fixed |
| SEC-10 | Deleting a missing marketing segment returned 200. | `firstOrFail` → 404. | Fixed |
| SEC-11 | The session cookie's `secure` flag depended on an env var. | Defaults to on in production; preflight checks it. | Fixed |
| SEC-12 | Reverb `allowed_origins` is `*`. | Every channel is private and authorised server-side (`routes/channels.php`), so the origin is not the security boundary. Restrict it if a public channel is ever added. | Accepted |
| SEC-14 | Two-factor is optional by default (owner's decision), so a stolen owner or Super Admin password is enough to sign in. | Accounts that turn 2FA on are always challenged. Enforcement is one env setting (`TWO_FACTOR_REQUIRED_ROLES`, `PLATFORM_TWO_FACTOR_REQUIRED`). Per-account login throttles stay. Recommended on before real salons go live. | Accepted |
| SEC-13 | Some form requests validate before authorising, so an unauthorised user can learn field rules. | The rules are not secret, and the write is still refused (`ZeroPermissionCrawlTest`). | Accepted |
| OPS-02 | `horizon:snapshot` could run on every server. | `onOneServer`. | Fixed |
| OPS-03 | No alert when the scheduler stops, and Horizon wait alerts covered only `default`. | `analytics:aggregate` pings `SCHEDULER_HEARTBEAT_URL`; long-wait thresholds added for payments, webhooks and notifications. | Fixed |
| MOB-05 | Thumbnails were decoded at full size (memory on long history sessions). | `cacheWidth`/`ResizeImage`. Leak sweep: `leak_sweep_test.dart`. | Fixed |
| MOB-06 | Chips were 40 dp tall, below the 48 dp touch target. | `SbChip` minimum height 48. | Fixed |

## Checks with no finding (evidence)

- **Authorisation on every route (SEC-03).**
  - `docs/audit/route-matrix.md` (generated by `php artisan audit:route-matrix`) maps all 397 routes to their guard, middleware, permission and throttle.
  - `RouteInventoryTest` fails if a new route lacks its guard, tenant, 2FA or throttle middleware, or if a retryable money/booking/redeem POST is not idempotent.
  - Role-denial checks return 403 on every guarded write.
- **Tenant isolation, re-run on all endpoints (SEC-01, SEC-02).**
  - `CrossSalonCrawlTest` signs in as salon A's owner and calls every id route with salon B's real ids (125 requests): no 2xx, 3xx or 5xx.
  - Salon B's rows are byte-identical afterwards.
  - `ZeroPermissionCrawlTest` calls every dashboard route as a member with no role.
- **Mass assignment.** Models use `$fillable`. Actions take validated DTOs. `salon_id` never comes from input (the crawl would have caught writes).
- **File uploads.**
  - MIME and extension are allow-listed, with size limits.
  - Files are stored private and served through signed URLs with a sandbox CSP.
  - PII images are re-encoded.
- **SSRF in webhooks.** Inbound webhooks are signature-verified (Tap, Meta) and never fetch caller-supplied URLs. Outbound hosts are fixed.
- **Secrets in apps.**
  - Both APKs and the repository were scanned for key patterns (`sk_live`, `AKIA…`, private keys, `sk-ant`, Slack tokens). Clean; the only hits were Vulkan library false positives.
  - CI repeats the APK scan on every PR.
  - The apps hold only the API base URL.
- **Sessions and 2FA.**
  - Encrypted sessions with `secure` and `httpOnly` cookies, `SameSite=lax`, 120-minute idle timeout, host-only cookies per salon.
  - TOTP is required for owners, general managers and platform admins.
  - Impersonation is logged and visible to the salon.
- **Scheduler single-run.** Every scheduled task is `onOneServer()`; the long ones also use `withoutOverlapping()`.
- **Webhook replay.** A payment webhook replay is ignored (`PosApiTest`: "completes a draft from a signed webhook once, and ignores the replay"). WhatsApp delivery webhooks apply once (`NotificationHubTest`). Both re-run green in Phase 15.
- **RTL.**
  - `check-rtl.mjs` (dashboard) and `very_good_analysis` plus code review (apps): no left/right in layout code.
  - The Arabic golden set covers every key screen.

## OWASP ASVS 4.0 Level 2 — summary

| Chapter | Result | Notes |
|---|---|---|
| V1 Architecture | Pass | Tenancy, provider interfaces and server-side business rules (ADRs 001–020). |
| V2 Authentication | Pass with exception | Bcrypt; per-account and per-IP throttles; TOTP available to everyone but optional by default (SEC-14); OTP hashed, 5 min TTL, 5 attempts; review sign-in is config-gated. |
| V3 Session management | Pass | Rotation on login; idle timeout; secure cookie flags; token refresh rotation and revocation for the apps. |
| V4 Access control | Pass | Policies on every route; route matrix and two crawls; deny by default. |
| V5 Validation and encoding | Pass | Form requests; Vue escaping; no raw HTML from users; parameterised SQL only. |
| V6 Cryptography | Pass | Laravel encrypter (AES-256-GCM) for secrets at rest (2FA secrets, WhatsApp tokens); HMAC for OTP and phone hashes; backups AES-256 with PBKDF2. |
| V7 Errors and logging | Pass | Envelope errors without internals; Sentry without PII or SQL bindings; audit log for sensitive actions. |
| V8 Data protection | Pass | PII map, retention jobs, erasure, EXIF stripping, no card data. |
| V9 Communications | Pass (deploy) | TLS 1.2+ and HSTS (Nginx + middleware); DB over TLS. |
| V10 Malicious code | Pass | Lock files committed; CI from clean installs. |
| V11 Business logic | Pass | Idempotency keys; concurrency tests for booking, redeem and payment. |
| V12 Files and resources | Pass | See uploads above. |
| V13 API | Pass | Sanctum tokens; per-route throttles; JSON-only errors; CSP on API. |
| V14 Configuration | Pass | `smartbarber:preflight` blocks debug, fake drivers and missing keys; security headers; dependencies pinned. |

## Restore drill log

| Date | Backup | Tables | Rows | Restore time | Checksums |
|---|---|---|---|---|---|
| 2026-11-29 | perf DB (`smartbarber_perf`), encrypted | 130 | 870,834 | 56 s (backup 5 s) | identical |
