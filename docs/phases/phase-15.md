# Phase 15 — Audit, hardening and release — Report

Status: **DONE for everything code can do.** Every quality gate passes (section 6). Launch still needs accounts, keys and DNS that only you can provide; they are in "Items for you" and in `docs/release/go-live-checklist.md`.

**Items for you:**
- **One critical finding, now fixed:** sign-in codes were never really sent. Only a log driver existed, so no customer could have signed in on production. I added Twilio SMS (ADR-020). **You need a Twilio account** with a Qatar-registered sender ID: set `SMS_PROVIDER=twilio` and the `TWILIO_*` values. If you'd prefer a local Gulf SMS aggregator, it is one class behind the same interface.
- **Visible change:** the light-theme gold is darker (`#7E6536`, was `#B8975A`) because the old gold failed WCAG AA contrast for text (2.76:1). Warning and success colours are slightly darker too. The dark theme is unchanged.
- **What I could not do here:**
  - Sign release builds: there is no keystore, and Maven is rate-limited here, so a signed release APK wasn't built. The signing guard was verified offline.
  - Measure start-up time on a real phone (no device or simulator). Sentry traces it in the field.
  - Run the first restore drill on *production* data. The drill ran on the 870 k-row perf database.
- **Store submission needs, from you:**
  - Apple Developer and Google Play accounts (company-owned) and upload keystores.
  - Firebase project values (`FIREBASE_*` defines) for customer-app push.
  - Sentry DSNs.
  - Live privacy policy, support and account-deletion pages.
  - The store listing text (ar/en), privacy answers and review notes are written in `docs/release/app-stores.md`.
- **Defaults I chose:**
  - Sentry for error reporting (backend and apps).
  - Twilio for SMS.
  - 30-day encrypted backups at 02:40 UTC.
  - Logs kept 14 days; notification logs 13 months; read inbox items 6 months.
  - All are in ADR-020 and the env reference.
- **Phases 4–15 are not deployed** to the live site (barbers.athardesign.qa still runs Phase 3). The new `infra/` and workflows target a fresh production setup on `smartbarber.app`. They don't touch the current server.

## 1. Audit (auditor first)
Full report with evidence: `docs/audit/report.md`. 1 critical, 10 high, 15 medium and 10 low findings. **All critical and high are fixed.** Three are accepted with reasons: device start-up time, Reverb origins `*` on private-only channels, and validate-before-authorise.

| Area | What was checked | Result |
|---|---|---|
| ASVS L2 | 14 chapters | Pass (table in the report) |
| Authorisation | Route × role matrix for all 397 routes (`docs/audit/route-matrix.md`, `php artisan audit:route-matrix`); `RouteInventoryTest` enforces guards, tenancy, 2FA, throttles and idempotency; a zero-permission crawl over every dashboard route | No hole found |
| Tenant isolation | `CrossSalonCrawlTest`: salon A's owner sends salon B's real ids to every id route (125 requests) | No leak; salon B's rows byte-identical afterwards |
| Headers / CSP | Nothing was set | **Fixed** (SEC-05) |
| Rate limits, sessions, 2FA | Anonymous traffic shared one bucket; logins limited per IP only | **Fixed** (REL-01, SEC-06) |
| Uploads, SSRF, secrets | EXIF kept; one paging URL followed to any host; APK and repo secret scans clean | **Fixed** (DATA-04, SEC-07) |
| Queries | EXPLAIN on the 20 heaviest (`docs/audit/explain.md`); N+1 on roles; 5 indexes | Dashboard 1,267 → 168 ms, sales report 5,011 → 474 ms |
| Backup / restore | Encrypted dump, then a restore drill | 130 tables, 870,834 rows, 56 s, identical checksums |
| PII | Map, retention and deletion (`docs/audit/pii-map.md`) | Erasure now removes photos, AI sessions, notes and message contents |
| Reliability | Job retries, failed-job alerts, webhook replay, payment retry storm (12 parallel processes), Reverb reconnect, `onOneServer` | Retries and reconnect refetch added; storm and replay verified |
| Mobile | Crash handling; image memory; leak sweep; RTL; screen-reader labels; 200 % text; contrast; tap targets | Crash guard, contrast tokens, overflow and tap-target fixes |

## 2. Fixes in this phase (beyond the audit commits before this report)
- **SMS:** `TwilioSmsProvider` + `SmsOtpProvider` (ar/en text, queued, retried; errors never contain the code).
- **`php artisan smartbarber:preflight`:** refuses a production release with debug mode, fake/log drivers or missing provider keys; warns on review sign-in, no Sentry and local media. `deploy.sh` runs it before migrating.
- **App-store review sign-in:** `OTP_REVIEW_PHONE` + `OTP_REVIEW_CODE` give one phone a fixed code with no SMS. Off unless both are set.
- **Sentry for Laravel** (handler integration, no PII, no SQL bindings).
- **Android release signing** from `key.properties`, failing closed.
- **iOS privacy manifests** and usage strings.
- **Scheduler heartbeat** (`SCHEDULER_HEARTBEAT_URL`) and Horizon long-wait thresholds for payments, webhooks and notifications.

## 3. Release
| Deliverable | Where |
|---|---|
| Environments, topology, server setup | `infra/README.md` |
| Every env var (secrets marked, none filled) | `infra/env/production.env.example`, `staging.env.example` (checked against every `env()` the config reads) |
| Nginx (wildcard salons, admin, api, Reverb wss) | `infra/nginx/smartbarber.conf` |
| Horizon + Reverb processes | `infra/supervisor/smartbarber.conf` |
| Scheduler + daily backup with heartbeat | `infra/cron/smartbarber` |
| Zero-downtime deploy, auto switch-back, keeps 5 releases; never as root | `infra/deploy/deploy.sh`, `rollback.sh` |
| Encrypted backups, 30-day retention | `infra/backup/*.sh`, `infra/s3-lifecycle.json` |
| Logging, error reporting, uptime | `docs/release/monitoring.md` |
| CI on PR: pint, larastan, pest (4 suites with MySQL + Redis), lint/RTL/i18n, type check + build, flutter analyze/test/codegen check, both APKs, APK secret scan | `.github/workflows/ci.yml` |
| main → staging | `.github/workflows/deploy-staging.yml` |
| Tag → production (reviewer approval, expand-only migration check, one server at a time, smoke test, GitHub release) | `.github/workflows/release.yml`, `docs/release/migrations.md` |
| Store kit: bundle ids, signing, privacy manifests, App Privacy + Data safety answers, ar/en listings, screenshot plan, review notes with demo accounts | `docs/release/app-stores.md` |
| Go-live checklist | `docs/release/go-live-checklist.md` |
| Rollback plan (code, bad data, disaster recovery; RPO/RTO) | `docs/release/rollback-plan.md` |

The workflows have not run on GitHub yet; they will on the next PR. They need these GitHub environments and secrets:
- `staging`: `STAGING_SSH_HOST`, `STAGING_SSH_KEY`, `STAGING_KNOWN_HOSTS`.
- `production`, with required reviewers: `PROD_SSH_HOSTS`, `PROD_SSH_KEY`, `PROD_KNOWN_HOSTS`.

## 4. Files created (this report's commits)
- `backend/app/Core/Providers/Sms/{TwilioSmsProvider,SmsOtpProvider}.php`
- `backend/app/Core/Support/Preflight.php`
- `backend/config/sentry.php`
- `backend/tests/Feature/Release/{PreflightTest,TwilioSmsTest}.php`
- `apps/{customer,staff}/ios/Runner/PrivacyInfo.xcprivacy`
- `infra/**`
- `.github/workflows/{ci,deploy-staging,release}.yml`
- `docs/release/{app-stores,go-live-checklist,rollback-plan,migrations,monitoring}.md`
- `docs/audit/report.md`
- `docs/architecture/adr/020-hardening-and-release.md`

Earlier Phase 15 commits added the security tests, the perf fixes, erasure listeners, the backup scripts, the crash guard and the sweeps (see `git log`).

## 5. Files modified (this report's commits)
- `CoreServiceProvider` (SMS binding, limiter cleanup)
- `OtpService` (review phone)
- `config/{smartbarber,horizon}.php`
- `lang/{ar,en}/auth.php`
- `routes/console.php` (preflight, heartbeat)
- `bootstrap/app.php` (Sentry)
- `composer.json`/`lock`
- Android `build.gradle.kts` and iOS `Info.plist`/`project.pbxproj` in both apps
- `CustomerOtpTest`

## 6. Tests and quality gates (all run in this environment, 2026-11-29)
| Gate | Result |
|---|---|
| Pint | pass |
| Larastan (level 6+) | 0 errors |
| Pest — Unit, Feature, Architecture | **501 passed** (5,763 assertions) |
| Pest — Concurrency (real parallel processes) | **6 passed** (incl. payment retry storm) |
| `npm run lint` (ESLint, RTL 133 files, i18n 1,957 keys) | pass |
| `npm run build` (vue-tsc + Vite) | pass |
| `flutter analyze --fatal-infos` (5 packages/apps) | no issues |
| `flutter test` | sb_core 21, sb_api 13, sb_ui 6, customer 119, staff 63 — all pass |
| Generated files up to date | pass (Riverpod outputs regenerated and committed) |
| Both debug APKs build | pass (the first try hit a Maven Central 429; the retry built both) |
| APK secret scan (CI pattern) | 0 hits in both APKs |
| `bash -n` deploy/rollback, YAML parse of workflows, plist parse of manifests | pass |

## 7. Known limits and follow-ups
- Release builds and store uploads need your keys and accounts (above).
- Device start-up time is measured in the field (MOB-02); check Sentry in launch week.
- Reverb runs on one host. Set `REVERB_SCALING_ENABLED=true` before adding a second WebSocket server.
- No self-service salon sign-up and no automatic card renewals (as in Phase 14).
- Run the restore drill quarterly and log it in `docs/audit/report.md`.
