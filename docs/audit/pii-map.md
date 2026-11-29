# Personal data map, retention and deletion

Phase 15 audit (DATA-01…05), as of 2026-11-29. "Erased on deletion" means: when a customer deletes their account in the app (`POST /customer/me/deletion-request` → queued `AnonymiseCustomerAccount`, retried 5× with backoff). The salon keeps business records — bookings, sales, invoices, payments and loyalty ledgers — without anything that identifies the person.

## Customers (customer app and salon profiles)

| Where | What | Why | Retention | On account deletion |
|---|---|---|---|---|
| `customer_accounts` | phone, name, email, avatar, notification preferences, locale | sign-in, profile | while the account exists | phone → one-way hash, name/email/preferences cleared, avatar file deleted, row soft-deleted |
| `customers` (one per salon) | name, phone, email, birthday, internal notes, tags | the salon's client card | while the salon keeps the client | name → "Deleted customer", phone → keyed hash, the rest cleared; audit-row values redacted |
| `bookings` | customer notes, internal notes | the appointment | business record (kept) | customer and staff notes cleared (Booking listener; staff notes new in Phase 15); upcoming bookings cancelled |
| `booking_reviews` | rating, comment | reviews | kept | comment cleared (Booking listener) |
| `customer_hair_history` | style, guards, private and visible notes | "same as last time" | kept as visit history | **notes cleared** (new, DATA-02) |
| `hair_history_photos` + `media` | photos of the person (consented) | haircut history | while consent stands; deleted on consent revoke | **files and rows deleted** (new, DATA-02) |
| `customer_photo_consents` | consent given/withdrawn, by whom, when | proof of consent | kept (evidence) | kept (no free text) |
| `ai_studio_sessions` / `ai_generations` + `media` | face photo, generated images | AI Hair Studio | originals purged after the salon's retention days (default 30, `ai-studio:purge`) | **sessions deleted, files purged** (new, DATA-02) |
| `ai_recommendations` | suggested styles | AI Hair Studio | kept | **deleted** (new) |
| `customer_favourite_styles` | favourite styles | quick rebooking | kept | **deleted** (new) |
| `communication_consents` | opt-in/out per channel (ledger) | legal proof (marketing, WhatsApp STOP) | kept (evidence) | kept |
| `whatsapp_contacts` | phone, 24-hour window | WhatsApp rules | kept | phone row stays for opt-out enforcement |
| `notification_logs` | message variables, rendered text, delivery status | delivery and campaign reports | **13 months** (`notifications:prune`, new) | **variables and text cleared** (new, DATA-03) |
| `notifications` (in-app inbox) | title, body | inbox | read items **6 months** (new) | **deleted** (new) |
| `devices` | FCM push token, platform | push | until sign-out/expiry | deleted (signed out everywhere) |
| `personal_access_tokens`, `refresh_tokens` | token hashes | sessions | pruned daily after expiry (`auth:prune-tokens`) | deleted |
| `otp_codes` | phone, hashed code | sign-in | pruned daily | — |
| `invoices` (customer snapshot) | name, phone at the time of sale | tax invoice (legal) | kept (legal retention) | kept — legally required document |
| `pos_orders`, `payments` | customer link, amounts; **no card data** (gateway holds it) | sales | kept | link stays to the anonymised profile |

## Staff and owners

| Where | What | Retention / deletion |
|---|---|---|
| `users` | name, email, phone, password hash, 2FA secret and recovery codes (encrypted at rest) | while the person has an account; deactivated members keep history |
| `staff_invitations` | email/phone, name | until accepted, revoked or expired |
| `assistant_conversations` / `assistant_messages` | questions staff ask the AI assistant | kept per salon |
| `audit_logs` | who changed what (old/new values), IP, user agent; `impersonator_id` for support sessions | kept (security record); customer values redacted on erasure |
| `sessions` | IP, user agent | session lifetime (120 min idle) |
| `impersonations` | admin, reason, IP | kept (shown to the salon) |

## Platform

| Where | What | Retention |
|---|---|---|
| `platform_admins` | name, email, 2FA | while employed |
| `support_notes` | free text about a salon | kept; platform-only |
| `platform_invoices` | salon legal name, amounts | legal retention |
| Logs (`storage/logs`) | errors; **slow-query log includes query bindings (may contain phone numbers)** | daily files, 14 days; slow-query logging is off unless `SLOW_QUERY_MS` is set |
| Backups | everything above | encrypted (AES-256), **30 days**, then deleted by the bucket lifecycle |

## Protections in place
- **Photos of people** are stored private, served only through short-lived signed URLs with a sandboxed CSP, and **re-encoded on upload so EXIF (GPS, device, time) is stripped** (new, DATA-04).
- **Phone numbers** of deleted customers are one-way keyed hashes; they can't be reversed without the app key.
- **Card data** never reaches the platform (hosted checkout).
- **Tenant isolation** is proven over every id route (`CrossSalonCrawlTest`).
