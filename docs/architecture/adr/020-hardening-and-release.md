# ADR-020 — Hardening, release and operations

Status: Accepted (2026-11-29) · Phase 15

## Context
Phase 15 audits the platform before launch and defines how it is shipped and run. The decisions below are the ones that are hard to change later, or that a future engineer would otherwise re-argue.

## Decisions

1. **CSP with per-request nonces, not hashes or `unsafe-inline` scripts.**
   - Vite and Inertia already support a nonce (`Vite::useCspNonce()`).
   - `style-src` keeps `'unsafe-inline'` because Vue's style bindings and Tailwind runtime classes need it. Style injection is far less dangerous than script injection.
   - The API sends `default-src 'none'`.
   - Headers are set by the app (`SecurityHeaders`), not Nginx, so they are tested.
2. **Error reporting: Sentry**, for the backend (`sentry/sentry-laravel`) and the apps (`sentry_flutter`).
   - One tool covers PHP, Flutter, releases and performance traces.
   - PII is off on both sides; SQL bindings and screenshots are not sent.
   - The backend reports through Laravel's exception handler, so the user-facing error envelope is unchanged.
   - Any equivalent can replace it: the apps use the `CrashReporter` interface, and the backend uses only the handler integration.
3. **SMS: Twilio Messages API behind `SmsProvider`.**
   - Twilio is available in Qatar and the Gulf, supports registered alphanumeric sender IDs and Messaging Services, and is a plain HTTPS call (no SDK).
   - A local Gulf aggregator can replace it with one class.
   - Codes go through the queue (rule 9); errors throw so the job retries, and never include the message body.
4. **App-store review sign-in** is a config-gated phone and fixed code, not a backdoor account type.
   - Both values are required, the code must be six digits, and no SMS is sent.
   - It is off by default; preflight warns while it is on.
   - It is the smallest mechanism that satisfies Apple 2.1 and Google's demo-account requirement for an OTP-only app.
5. **`smartbarber:preflight` gates every production deploy.**
   - It fails on debug mode, fake/log drivers (payments, WhatsApp, AI, SMS, mail, queue, cache, broadcast), missing provider keys and insecure cookies.
   - It warns on the review sign-in, missing Sentry and local media.
   - It is config-only, so it is safe to run anywhere.
6. **Zero-downtime deploys:** release directories plus an atomic `current` symlink, `migrate --isolated`, and an automatic switch-back when `/up` fails. This is cheap and needs no extra tooling (no Envoyer or Kubernetes at launch).
   - It requires **expand-only migrations** in every release (`docs/release/migrations.md`); the release workflow enforces this with a destructive-change check.
   - Contract changes ship as their own reviewed release.
7. **Backups: logical dumps,** encrypted with AES-256 (PBKDF2 key file), sent to a bucket with a 30-day lifecycle. A managed database's point-in-time recovery, if available, is an addition, not a replacement.
   - Dumps can be restored anywhere (including a scratch database for partial recovery) and are tested quarterly.
8. **Darker gold accent (`#7E6536`) on light surfaces.** The original `#B8975A` failed WCAG AA for text (2.76:1). The dark theme keeps the brighter gold, which passes on dark surfaces. `contrast_test.dart` guards every token pair.
9. **Release signing fails closed.** An Android release build without `key.properties` stops with an error rather than falling back to the debug key.

10. **Two-factor is optional by default** (owner's decision, 2026-11-30; this replaces ADR-002's mandatory rule for owners, general managers and Super Admins).
    - Anyone can still turn it on, and enabled accounts are always challenged.
    - `TWO_FACTOR_REQUIRED_ROLES` and `PLATFORM_TWO_FACTOR_REQUIRED` switch enforcement back on without a release.
    - Horizon follows the same switch.
    - The test suite runs with enforcement on; `TwoFactorOptionalTest` covers the default.

## Consequences
- Every new route must pass `RouteInventoryTest` (guards, tenancy, 2FA, throttle, idempotency); every new id route is covered by `CrossSalonCrawlTest` automatically.
- New provider integrations must add their "fake" value and keys to `Preflight`.
- Store submission needs company-owned accounts, signing keys and Firebase/Sentry/Twilio credentials. None are in the repository.
