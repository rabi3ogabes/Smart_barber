# Go-live checklist (Phase 15)

Tick every line on the day before launch (T-1) and again at launch (T-0). One named owner per section. A line that is not ticked means it is not ready; a red line blocks the launch.

## 1. Code and gates (engineering)
- [ ] The release tag `vX.Y.Z` points at a commit with green CI: pint, larastan, pest (all four suites), lint, type check, build, flutter analyze/test and both APK builds.
- [ ] Every critical/high finding in `docs/audit/report.md` is Fixed, or Accepted with a named owner.
- [ ] The release's migrations are expand-only (the release workflow checks this) and were timed on a restored production-size copy.
- [ ] `php artisan smartbarber:preflight` passes on production with no errors (deploy.sh runs it too). It refuses debug mode, fake/log drivers (payments, WhatsApp, AI, SMS, mail, queue, cache) and missing keys. Read every warning.

## 2. Infrastructure (ops)
- [ ] DNS: apex, `*.`, `admin.`, `api.`, `ws.` and `media.` resolve. TTL is lowered to 300 s a day before launch.
- [ ] Wildcard TLS certificate is valid for more than 30 days and auto-renews (DNS-01). SSL Labs grade A.
- [ ] Nginx, Supervisor (Horizon, Reverb) and cron are installed from `infra/`. `supervisorctl status` shows both RUNNING.
- [ ] `php artisan about` on production shows the right cache, queue, broadcast and filesystem drivers.
- [ ] Horizon is reachable only at `admin.` for a platform admin with 2FA; `/horizon` on a salon host returns 404.
- [ ] Redis needs a password and is not reachable from the internet. MySQL accepts TLS only, from app servers only.
- [ ] S3 buckets: media is private with versioning on; backups have the 30-day lifecycle (`infra/s3-lifecycle.json`) and block public access.
- [ ] CDN in front of the media bucket; its URL is in `MEDIA_CDN_URL`.
- [ ] The deploy user can `sudo` only `systemctl reload php8.3-fpm`. Root SSH login is off.

## 3. Data safety (ops + engineering)
- [ ] The first production backup ran, and was **restored** into a scratch database with checksums matching (`infra/backup/restore.sh`). Restore time recorded: ____ min.
- [ ] Backup key: on the server (0400), plus an offline copy held by two named people.
- [ ] Backup heartbeat alert is armed (no OK ping in 26 h → page).
- [ ] `notifications:prune`, `ai-studio:purge` and `auth:prune-tokens` appear in `php artisan schedule:list`.

## 4. Monitoring (ops)
- [ ] A test exception reaches Sentry: `php artisan sentry:test`. Alert routing goes to on-call.
- [ ] Uptime checks are green from 2+ regions: `/up`, the API app-config, a dashboard login, and `wss://ws.`.
- [ ] Scheduler heartbeat (`SCHEDULER_HEARTBEAT_URL`) is green.
- [ ] Horizon long-wait notifications reach on-call.
- [ ] Mobile release builds carry `SENTRY_DSN` and `APP_RELEASE`.

## 5. Security (security owner)
- [ ] Production `.env` is 0600, owned by deploy, and not in any backup that leaves the server unencrypted.
- [ ] All provider keys are live keys, scoped (bucket-only IAM key, Tap live key, Meta system-user token) and stored in the password manager.
- [ ] Decide on two-factor. It is optional by default. To enforce it, set `TWO_FACTOR_REQUIRED_ROLES=owner,general_manager` and `PLATFORM_TWO_FACTOR_REQUIRED=true`. Strongly recommended for Super Admins, who can see every salon.
- [ ] Response headers checked on a salon host: CSP with nonce, HSTS, `X-Frame-Options: DENY`, nosniff.
- [ ] WhatsApp webhook signature verification is on (`WHATSAPP_APP_SECRET` set) and the Tap webhook secret is set. A replayed webhook is ignored (tested on staging).
- [ ] `OTP_REVIEW_PHONE`/`OTP_REVIEW_CODE` are set only during an app review window.

## 6. Payments and messaging (product + ops)
- [ ] A sign-in code SMS reached a real Qatari phone (Ooredoo and Vodafone), in Arabic and English, within 30 s. The sender ID is registered.
- [ ] A real QAR 1.00 card payment on production was captured and then refunded. The ledger shows payment + refund rows and the invoice is correct.
- [ ] WhatsApp templates are approved by Meta in ar and en. A test message was delivered to a real phone.
- [ ] Push: a test booking notification arrived on iOS and Android release builds.
- [ ] Transactional email (invoice, staff invitation, password reset) arrives and passes SPF/DKIM/DMARC.

## 7. Apps (mobile owner)
- [ ] Store builds use `env/prod.json`, are signed with the upload key, and have their version and build number raised.
- [ ] Listings, screenshots, privacy answers and review notes are filled from `docs/release/app-stores.md`, in ar and en.
- [ ] Privacy policy, support and account-deletion pages are live.
- [ ] Both apps were approved. Release is set to manual, so they publish when the backend is ready.
- [ ] The minimum supported app version is set in app-config (forced-update path tested).

## 8. People (owner)
- [ ] The first salons are onboarded on production: branches, timezone, services, prices in QAR, staff invited.
- [ ] Support inbox and WhatsApp support number are staffed for launch week.
- [ ] The rollback plan was read by everyone on call. Who can decide a rollback: ____ (two names).
- [ ] Launch window is a quiet hour (Doha morning, not Thursday evening or Friday).

## T-0 run sheet
1. Lower DNS TTL (done at T-1). Post in the status channel: "deploy starting".
2. Tag `vX.Y.Z` and approve the `production` environment in GitHub Actions.
3. Watch the release run: migrate, switch, health check, smoke test.
4. Manual smoke test, about 10 min: owner login with 2FA; create a booking from the customer app; check in; take a POS sale with cash; issue the invoice; see a live calendar update; Horizon has no failed jobs.
5. Watch Sentry, Horizon and uptime for 60 minutes. Rollback triggers are in `rollback-plan.md`.
6. Publish the apps in both stores.
7. Post in the status channel: "launch complete", with the tag and time.
