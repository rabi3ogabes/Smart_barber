# API map — phases 1–6

Status: **Accepted (Phase 0, 2026-11-27)**. All paths are under `/api/v1`. Responses use the envelope from `laravel.md`. `{x}` path parameters are ULID `public_id`s, except `{salon}`, which accepts the slug or the public_id.

## Auth and tenant rules

| Guard | Who | Token | How the salon is known |
|---|---|---|---|
| `customer` | Customer app | Sanctum token on `customer_accounts`, `salon_id` null | From the **resource**: `{salon}` for public reads; for writes, the branch or booking named in the request, whose salon is looked up server-side. A client-supplied `salon_id` field is never read. |
| `staff` | Staff app | Sanctum token on `users`, bound to **one** membership (`personal_access_tokens.salon_id`) | From the token. Switching salon issues a new token. |
| `web` | Dashboard (Inertia) | Session cookie | From the subdomain `{slug}.smartbarber.app` and the user's membership in it. |
| none | Public | — | — |

Column meanings: **Auth** = guard (`public`, `customer`, `staff`). **Perm** = permission key from `permissions.md` (scope applies), or `own` for customer ownership. **Idem** = an `Idempotency-Key` header is required (✓) or accepted (○). **Ph** = phase. Every write endpoint is rate-limited per user and per salon.

---

## Phase 1 — Foundation

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/meta/app-config` | public | — | | Minimum app version, maintenance flag, supported locales |
| POST | `/customer/auth/otp` | public | — | | `{phone}`; throttled per phone and per IP; returns `retry_after` |
| POST | `/customer/auth/otp/verify` | public | — | | `{phone, code, device}` → access + refresh token; creates the `customer_account` on first login |
| POST | `/customer/auth/refresh` | public (refresh token) | — | | Rotates the refresh token |
| POST | `/customer/auth/logout` | customer | own | | Revokes the token and its device |
| GET | `/customer/me` | customer | own | | |
| PATCH | `/customer/me` | customer | own | | Name, email, locale |
| POST | `/staff/auth/login` | public | — | | `{email, password, device_name?}` → tokens; or 409 `TWO_FACTOR_REQUIRED` with `data.challenge_token`; or 409 `SALON_SELECTION_REQUIRED` with `data.selection_token` + `data.memberships[]`; or 403 `TWO_FACTOR_ENROLLMENT_REQUIRED` (Owner/GM must enrol in the dashboard first) |
| POST | `/staff/auth/2fa` | public (challenge) | — | | `{challenge_token, code}` (TOTP or recovery code) → tokens or 409 `SALON_SELECTION_REQUIRED` |
| POST | `/staff/auth/select-salon` | public (selection) | — | | `{selection_token, membership}` → salon-bound tokens |
| POST | `/staff/auth/refresh` | public (refresh token) | — | | |
| POST | `/staff/auth/logout` | staff | — | | |
| GET | `/staff/me` | staff | — | | User, current salon, roles, permissions, branches, enabled features |
| GET | `/staff/me/salons` | staff | — | | For the salon switcher |
| POST | `/devices` | customer | own | | `{fcm_token, platform, app, locale, app_version}` (upsert) |
| DELETE | `/devices/{fcm_token}` | customer | own | | |
| POST | `/staff/devices` | staff | — | | Same body; under `/staff` so the device records the token's salon |
| DELETE | `/staff/devices/{fcm_token}` | staff | — | | |

## Phase 2 — Salon, branches, staff, schedules

Customer-facing reads (staff and dashboard management goes through Inertia, listed below):

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/salons/{salon}` | public | — | | Name, logo, cover, contact, booking policy text, **enabled features** |
| GET | `/salons/{salon}/branches` | public | — | | Active branches with address, map pin, today's hours |
| GET | `/branches/{branch}` | public | — | | Weekly hours, upcoming closures |
| GET | `/branches/{branch}/barbers` | public | — | | Bookable barbers: photo, display name, bio, specialties, rating |
| GET | `/staff/schedule` | staff | `schedule.view` (O) | | `?from=&to=` (branch-local dates, ≤ 31 days). Own working intervals in UTC, grouped by branch |
| GET | `/staff/time-off` | staff | `timeoff.request` | | Own requests |
| POST | `/staff/time-off` | staff | `timeoff.request` | ○ | |
| POST | `/staff/time-off/{request}/cancel` | staff | `timeoff.request` | | Own requests: pending, or approved and not yet started |

## Phase 3 — Services catalog

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/branches/{branch}/service-categories` | public | — | | Only categories with services available in this branch |
| GET | `/branches/{branch}/services` | public | — | | `?category=`; returns `{services[], bundles[]}`: branch price, duration, add-ons; online-bookable, active, available at the branch; bundles only when all their services are |
| GET | `/branches/{branch}/services/{service}` | public | — | | Includes `barbers[]` who perform it, with their price when it differs |

## Phase 4 — Booking engine

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/branches/{branch}/slots` | public | — | | `?services[]=&addons[]=&barber=any\|{id}&date=YYYY-MM-DD`; display only, the write path re-checks |
| POST | `/customer/quotes` | customer | own | | `{branch, services[], addons[], barber}` → server quote (line items, tax, total) |
| POST | `/customer/bookings` | customer | own | ✓ | `{branch, services[], addons[], barber\|any, starts_at, notes}`; 409 `BOOKING_SLOT_TAKEN` with fresh slots |
| GET | `/customer/bookings` | customer | own | | `?scope=upcoming\|past`, cursor pagination, across salons |
| GET | `/customer/bookings/{booking}` | customer | own | | With the status timeline and the cancellation policy |
| POST | `/customer/bookings/{booking}/reschedule` | customer | own | ✓ | `{starts_at, barber?}`; the cancellation window applies (`BOOKING_CANCEL_WINDOW_PASSED`) |
| POST | `/customer/bookings/{booking}/cancel` | customer | own | ○ | `{reason}`; 422 `BOOKING_CANCEL_WINDOW_PASSED` |
| GET | `/customer/bookings/{booking}/calendar.ics` | customer | own | | Add to calendar: an RFC 5545 file with a stable UID, in UTC (built in Phase 5) |
| GET | `/staff/bookings` | staff | `booking.view` | | `?date=&barber=`; barbers get their own |
| GET | `/staff/bookings/{booking}` | staff | `booking.view` | | |
| POST | `/staff/bookings` | staff | `booking.create` | ✓ | Walk-in or phone booking; `{customer\|new_customer, …}` |
| POST | `/staff/bookings/{booking}/reschedule` | staff | `booking.reschedule` | ✓ | |
| POST | `/staff/bookings/{booking}/cancel` | staff | `booking.cancel` | ○ | |
| POST | `/staff/bookings/{booking}/confirm` | staff | `booking.status.update` | | |
| POST | `/staff/bookings/{booking}/arrive` | staff | `booking.status.update` | | |
| POST | `/staff/bookings/{booking}/start` | staff | `booking.status.update` | | |
| POST | `/staff/bookings/{booking}/complete` | staff | `booking.status.update` | ○ | |
| POST | `/staff/bookings/{booking}/no-show` | staff | `booking.no_show` | | `{waive_fee?}`; only after the start; the salon's fee is recorded as owed (`customer_dues`) |
| GET | `/staff/customers` | staff | `customer.view` | | `?q=` by name or phone (masked for barbers) |
| POST | `/staff/customers` | staff | `customer.create` | ○ | Quick create; returns the existing customer when the phone matches |

Broadcast channels (Reverb, private): `salon.{salon}.branch.{branch}` (calendar events), `customer.{account}` (own booking updates). Channel auth reuses the Policies.

## Phase 5 — Customer app core

As built. The salon always comes from the path, the code or the booking, never from a client `salon_id`.

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/salons/search` | public | — | | `?q=` (2–60 chars). Only active salons with the setting `listing.enabled` = true (default off, spec-review item 2). Matches the AR/EN name or the slug; max 20 |
| GET | `/salons/resolve` | public | — | | `?code=`: a slug, a public id, `https://{slug}.{domain}/…`, `https://…/s/{slug}` or `smartbarber://salon/{slug}`. Unknown or inactive → 404 `INVALID_SALON_CODE` |
| GET | `/customer/salons` | customer | own | | Salons this account has a profile in, most recent visit first |
| GET | `/customer/home` | customer | own | | `?salon=` (slug or id) and optional `&branch=`. Returns `salon` (with booking policy), the default `branch`, `next_appointment`, `book_again` (ids of the last completed visit), `review_prompt` (a completed visit in the last 14 days without a review), `popular_services` (most booked in 90 days, with branch prices) and `features` (`ai_studio`, `loyalty`) |
| POST | `/customer/me/avatar` | customer | own | | Multipart `avatar` (jpg/png/webp/heic, ≤ 5 MB, ≥ 96 px). Stored privately (ADR-009); the queued `ResizeAvatar` job crops it to 512 px. Returns the account with `avatar_url` |
| GET | `/customer/me/notification-preferences` | customer | own | | `{booking_updates, reminders, offers}`; defaults true, true, false |
| PUT | `/customer/me/notification-preferences` | customer | own | | Any subset of the three booleans. Reminders turned off stop `SendBookingReminder` |
| POST | `/customer/me/deletion-request` | customer | own | ○ | 202. Revokes every token and device at once, then queues `AnonymiseCustomerAccount` (spec-review item 12, see `modules.md`) |
| POST | `/customer/bookings/{booking}/review` | customer | own | ○ | `{rating 1–5, comment?}`. Completed bookings only (422 `REVIEW_NOT_ALLOWED`), once (409 `REVIEW_ALREADY_SUBMITTED`, enforced by a unique index). Recomputes the barber's cached rating |

Customer booking responses (`/customer/bookings…`, `next_appointment`) now also carry:
- `branch`: id, name, address, location, phone and timezone.
- `salon`: id, slug and name.
- `review` and `can_review`.

Dashboard routes (salon subdomain):

| Method | Path | Perm | Notes |
|---|---|---|---|
| GET | `/reviews` | `review.moderate` | Inertia page: summary (average, published, hidden), filters by status and rating, newest first; branch-scoped moderators see their branches |
| PUT | `/reviews/{review}` | `review.moderate` | `{status: published\|hidden, note?}`; audited as `review.moderated`; recomputes the barber rating |
| PUT | `/settings/salon` | `salon.settings.update` | Also takes `listing_enabled` (app search opt-in). The page shows the salon code, the app link and a printable QR |

## Phase 6 — POS, payments, invoices

As built. POS runs in the dashboard (Inertia, tablet-first); the staff-app POS screens arrive in Phase 8 and use these same staff endpoints. Request amounts are integer minor units; the only client-typed price is a tip.

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| POST | `/staff/pos/orders` | staff | `pos.access` (barbers: only with `pos.barber_checkout`) | ✓ | `{booking?, customer?, branch?}` opens a draft; from a booking the lines copy its price snapshot and barber. One order per booking |
| GET | `/staff/pos/orders/{order}` | staff | `pos.access` or `invoice.view` | | Lines, discounts, totals (Money), payments, invoices, `can` |
| POST | `/staff/pos/orders/{order}/items` | staff | `pos.access` | ○ | `{type: service\|addon\|product\|tip\|due, ref?, quantity?, barber?, amount?}`. Prices come from PricingService / the catalog; `due` adds the customer's outstanding balance |
| DELETE | `/staff/pos/orders/{order}/items/{item}` | staff | `pos.access` | | Draft orders only |
| POST | `/staff/pos/orders/{order}/discounts` | staff | `pos.discount.apply` (+ `above_threshold`) | ○ | `{calc: fixed\|percent, value, reason, item?}`; above the salon threshold → 403 `DISCOUNT_APPROVAL_REQUIRED` |
| POST | `/staff/pos/orders/{order}/complete` | staff | `payment.take` | ✓ | `{payments: [{method, amount, tendered?}]}` must add up to what is due. Cash needs an open shift (409 `CASH_SHIFT_REQUIRED`). Issues the invoice |
| POST | `/staff/pos/orders/{order}/refunds` | staff | `payment.refund` | ✓ | `{items: [{item, quantity}], method, reason}` → negative payment rows + credit note |
| POST | `/staff/pos/orders/{order}/void` | staff | `pos.order.void` | | Draft orders only |
| POST | `/staff/invoices/{invoice}/send` | staff | `invoice.resend` | ○ | `{channel: email\|whatsapp, to?}`. Email is queued; WhatsApp returns a `wa.me` link with the signed URL |
| GET | `/customer/invoices` | customer | own | | Across salons, cursor pages |
| GET | `/customer/invoices/{invoice}` | customer | own | | `url` and `pdf_url`: signed, 30-day links |
| POST | `/webhooks/payments/{provider}` | public (signature) | — | (event id) | Verifies the signature on the raw body, stores `gateway_webhook_events` once, returns 200 and processes on the `webhooks` queue; bad signature → 401 |
| GET | `/i/{invoice}`, `/i/{invoice}/receipt`, `/i/{invoice}/pdf` (web, root domain) | signed URL | — | | Public invoice (A4 HTML), 80 mm receipt and PDF; tampered or expired → 403 |

Error codes: `PAYMENT_METHOD_INVALID`, `PAYMENT_AMOUNT_INVALID`, `PAYMENT_TENDERED_TOO_LOW`, `PAYMENTS_DO_NOT_COVER_TOTAL` (422); `PAYMENT_GATEWAY_UNAVAILABLE` (503); `REFUND_NOT_ALLOWED`, `POS_ORDER_NOT_DRAFT`, `POS_ORDER_NOT_COMPLETED`, `CASH_SHIFT_REQUIRED`, `CASH_SHIFT_ALREADY_OPEN`, `CASH_SHIFT_NOT_OPEN` (409); `REFUND_EXCEEDS_PAYMENT`, `REFUND_QUANTITY_INVALID`, `POS_ORDER_EMPTY`, `POS_ITEM_INVALID`, `DISCOUNT_INVALID` (422); `DISCOUNT_APPROVAL_REQUIRED` (403).

## Phase 7 — Loyalty and memberships

As built. Every route is behind the salon's `loyalty` or `membership` feature (403 `FEATURE_NOT_AVAILABLE`). Spending sends an Idempotency-Key; the response is the re-priced POS order.

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/staff/pos/orders/{order}/loyalty` | staff | `pos.access` | | The sale customer's programs: points and their value, punch progress, ready rewards |
| POST | `/staff/pos/orders/{order}/loyalty/points` | staff | `pos.access` | ✓ | `{points}` → fixed discount; `LOYALTY_BELOW_MINIMUM`, `LOYALTY_INSUFFICIENT_POINTS`, `LOYALTY_REDEEM_TOO_LARGE` (with `max_points`), `LOYALTY_ALREADY_APPLIED` |
| POST | `/staff/pos/orders/{order}/loyalty/rewards/{reward}` | staff | `pos.access` | ✓ | Free service or add-on on the matching line, or % off; one reward per sale |
| GET | `/staff/pos/orders/{order}/membership` | staff | `pos.access` | | The customer's memberships with term usage, and the plans they could buy here (`membership.sell`) |
| POST | `/staff/pos/orders/{order}/membership/apply` | staff | `pos.access` | ✓ | Covers included services under lock; extras discount on the rest. `membership.covered` and `membership.limited` (`MEMBERSHIP_DAILY_LIMIT` / `MEMBERSHIP_QUOTA_USED`) explain the result |
| POST | `/staff/pos/orders/{order}/membership/sell` | staff | `membership.sell` | ✓ | `{plan}` (new) or `{membership}` (next term). Fulfilled at checkout |
| GET | `/customer/loyalty?salon=` | customer | own | | `{enabled, programs[]}` with history (30 rows) |
| GET | `/customer/memberships?salon=` | customer | own | | `{enabled, memberships[]}`: term, status, uses per included service |

Error codes: `CUSTOMER_REQUIRED`, `LOYALTY_RULES_INVALID`, `LOYALTY_INSUFFICIENT_POINTS`, `LOYALTY_BELOW_MINIMUM`, `LOYALTY_REDEEM_TOO_LARGE`, `LOYALTY_REWARD_NOT_APPLICABLE`, `MEMBERSHIP_PLAN_INVALID`, `MEMBERSHIP_NOTHING_TO_APPLY`, `MEMBERSHIP_DAILY_LIMIT`, `MEMBERSHIP_QUOTA_USED`, `MEMBERSHIP_PAUSE_NOT_ALLOWED` (422); `LOYALTY_RULES_LOCKED`, `LOYALTY_NOT_AVAILABLE`, `LOYALTY_ALREADY_APPLIED`, `LOYALTY_REWARD_UNAVAILABLE`, `MEMBERSHIP_ALREADY_ACTIVE`, `MEMBERSHIP_NOT_USABLE`, `MEMBERSHIP_INVALID_TRANSITION` (409).

**Dashboard (web, JSON where noted):**
- **Loyalty:** `/loyalty` page (`loyalty.view`); `/loyalty/programs` store and `{p}` update (`loyalty.manage`); JSON `/loyalty/customers/{c}` (`loyalty.view`); `/loyalty/customers/{c}/adjust` (`loyalty.adjust`, reason required, Idempotency-Key); `/pos/orders/{o}/loyalty`, `/points`, `/rewards/{r}`.
- **Memberships:** `/memberships` page with status tabs (`membership.view`); `/membership-plans` store and `{p}` update (`membership.manage`); JSON `/memberships/{m}` (detail, usage timeline, charges); `/memberships/{m}/pause`, `/resume`, `/cancel` (`membership.pause_cancel`); `/memberships/sell` (opens a POS sale; `membership.sell`, Idempotency-Key); `/pos/orders/{o}/membership`, `/apply`, `/sell`.

## Phase 8 — Staff app and haircut history

As built. Barbers reach only their own bookings and the customers they serve ("own" scope); anything else is 404. Photos are private media behind 10-minute signed URLs.

| Method | Path | Auth | Perm | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/staff/bookings?date=` | staff | `booking.view` | | (Phase 4) now includes `branch`; a barber sees only their own |
| POST | `/staff/bookings/{b}/sale` | staff | booking access | ○ | Opens (or returns) the booking's POS draft; `handoff.can_checkout` says if this user may take payment |
| POST | `/staff/bookings/{b}/sale/items` | staff | booking access | ✓ | `{type: service\|addon, ref}`; priced by the server |
| GET | `/staff/me/revenue` | staff | own | | Today's own sales (net of refunds), tips, services |
| GET | `/staff/haircut-styles` | staff | — | | Salon + platform styles |
| GET | `/staff/customers/{c}/card` | staff | `customer.view` + `hair_history.view` | | Visits, last visit and style (photos with `hair_history.photos.view`), favourites, preferred barber, notes (`customer.notes.private`), consent |
| GET | `/staff/customers/{c}/hair-history` | staff | `hair_history.view` | | Cursor pages; private notes for staff |
| GET | `/staff/customers/{c}/loyalty` | staff | `loyalty.view` | | Loyalty status for the card (feature `loyalty`) |
| POST | `/staff/customers/{c}/photo-consent` | staff | `hair_history.view` | ○ | `{granted}` given in person (channel `staff_device`) |
| POST | `/staff/bookings/{b}/hair-history` | staff | `hair_history.record` | ○ | One record per booking (in service or completed): styles, guard numbers (`sides, top, back, neckline, beard`), products, notes |
| POST | `/staff/hair-history/{h}/photos` | staff | `hair_history.record` | ○ | multipart `photo`, `angle`; 409 `PHOTO_CONSENT_REQUIRED` without current consent; max 6 |
| POST | `/staff/broadcasting/auth`, `/customer/broadcasting/auth` | bearer | channel rules | | Private Reverb channels for the apps |
| GET | `/meta/app-config` | — | — | | now includes `realtime` (public Reverb settings) |
| GET | `/customer/hair-history?salon=`, `/customer/hair-history/{h}` | customer | own | | Date, styles, barber, services, price, visible note, photos — never private notes |
| GET | `/customer/haircut-styles?salon=` | customer | — | | With `favourite` |
| PUT / DELETE | `/customer/favourite-styles/{s}?salon=` | customer | own | | |
| GET / PUT | `/customer/photo-consent` | customer | own | | `{salon, granted}`; revoking deletes this salon's photos |
| GET | `/customer/same-as-last-time?salon=` | customer | own | | Last visit's selection and barber, up to 6 suggested slots (14 days); 404 `NOTHING_TO_REPEAT` |

Error codes: `PHOTO_CONSENT_REQUIRED`, `HAIR_HISTORY_NOT_OPEN` (409); `HAIR_STYLE_INVALID`, `HAIR_PHOTO_LIMIT` (422); `NOTHING_TO_REPEAT` (404).

---

## Phase 9 — AI Hair Studio

As built. All routes take `?salon=` (slug or id) and need the salon's `ai_studio` feature (403 `FEATURE_NOT_AVAILABLE`). The customer profile comes from the signed-in account only; another customer's session or generation is 404. Images are 10-minute signed URLs to private media.

| Method | Path | Auth | Idem | Notes |
|---|---|---|---|---|
| GET | `/customer/ai-studio` | customer | | `usage` (`daily_limit`, `daily_used`, `salon_quota_reached` — the salon's monthly volume is not sent), `retention_days`, last 5 sessions, saved styles |
| GET | `/customer/ai-studio/options` | customer | | Salon + platform hair and beard styles; `lengths`, `fades`, `colours` codes |
| POST | `/customer/ai-studio/sessions` | customer | ○ | multipart `photo` (jpeg/png/webp ≤ 8 MB, ≥ 320 px); re-encoded without EXIF, longest side ≤ 1024; 422 `AI_PHOTO_INVALID`; throttled 6/min |
| DELETE | `/customer/ai-studio/sessions/{s}` | customer | | Deletes the photo, its previews and saved styles (files by a queued job) |
| POST | `/customer/ai-studio/sessions/{s}/generations` | customer | ✓ | `{hairstyle?, beard?, length?, fade?, colour?}` (at least one) → 202 `queued`; 429 `AI_STUDIO_DAILY_LIMIT` / `AI_STUDIO_MONTHLY_LIMIT`; 409 `AI_SESSION_EXPIRED`; 503 `AI_STUDIO_UNAVAILABLE` (no real provider in production) |
| GET | `/customer/ai-studio/generations/{g}` | customer | | Poll: `queued → processing → succeeded \| failed`; `result_url`, `original_url`, friendly `error`, `booking` (service + barber) |
| POST / DELETE | `/customer/ai-studio/generations/{g}/save` | customer | | Save or unsave a finished preview; 409 `AI_GENERATION_NOT_READY` |
| GET | `/customer/ai-studio/generations/{g}/share` | customer | | A watermarked JPEG (the stored result stays unmarked) |
| POST | `/customer/ai-studio/recommendations` | customer | | `{maintenance: low\|medium\|high, length: short\|medium\|long, vibe: classic\|modern\|bold\|natural}` → `label` (AR/EN, always), `top`, up to 2 `alternatives`, each with reasons (AR/EN) and `booking` |

Live: `ai.generation.finished` on `private-customer.{account}` (ids and status only); the app also polls.

Error codes: `AI_PHOTO_INVALID` (422), `AI_SESSION_EXPIRED`, `AI_GENERATION_NOT_READY` (409), `AI_STUDIO_DAILY_LIMIT`, `AI_STUDIO_MONTHLY_LIMIT` (429), `AI_STUDIO_UNAVAILABLE` (503).

---

## Phase 10 — Smart features

As built (ADR-015). Customer routes take `?salon=`; the customer comes from the signed-in account only.

| Method | Path | Auth | Perm / feature | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/customer/barber-matches?salon&branch&services[]&date?` | customer | — | | Each eligible barber with `score` 0–100, up to 3 `reasons` (AR/EN) and `next_free`; best first. A "match", never a measurement |
| GET | `/customer/rebooking?salon` | customer | `rebooking` | | `typical_interval_days`, `last_visit_on`, `predicted_next_visit_on`, `snoozed_until`, `has_upcoming_booking`, `due`; `null` without a prediction |
| POST | `/customer/rebooking/snooze?salon` | customer | `rebooking` | | `{days?: 3\|7\|14\|30}` "Remind me later" |
| GET | `/customer/queue?salon` | customer | `smart_queue` | | My open `entry` (place, `ahead`, estimate) and each branch's `waiting` and `wait_minutes` |
| GET | `/customer/queue/estimate?salon&branch&services[]` | customer | `smart_queue` | | The wait if I joined now |
| POST | `/customer/queue?salon` | customer | `smart_queue` | ✓ | `{branch, services[], barber?}` → 201; 409 `QUEUE_ALREADY_JOINED` / `QUEUE_CLOSED` / `QUEUE_FULL` |
| DELETE | `/customer/queue/{entry}?salon` | customer | own | | Leave |
| GET | `/staff/queue?branch` | staff | `queue.view`, `smart_queue` | | Board: entries in serving order (estimate, likely barber, priority, reason), barbers (free / busy until), `can` |
| POST | `/staff/queue` | staff | `queue.manage` (not own) | ✓ | Walk-in `{branch, name, phone, services[], barber?, priority?}` |
| POST | `/staff/queue/call-next` | staff | `queue.manage` (own: own chair) | ○ | `{branch, barber?}` (defaults to my chair); `null` when nobody fits |
| POST | `/staff/queue/{e}/call` · `/assign` · `/start` · `/finish` · `/left` · `/reorder` | staff | `queue.manage` (own: own chair for call/start/finish) | ○ start/finish | `start` books the time from now (source `queue`) and starts it; `finish` completes it; `reorder {position, reason}` is audited |

Live: `queue.changed` on `private-salon.{salon}.branch.{branch}`; `queue.updated` on `private-customer.{account}`. Notifications (Phase 11 delivery): `smart.rebooking_due` (link `smartbarber://rebook`), `queue.you_are_next`, `queue.called` (link `smartbarber://queue`).

Dashboard: `/queue` (board, JSON under `/queue/...` on the session), `/settings/smart` (reminder timing, quiet hours, cap, snooze; match weights; queue size).

Error codes: `QUEUE_ALREADY_JOINED`, `QUEUE_CLOSED`, `QUEUE_FULL`, `QUEUE_INVALID_TRANSITION` (409).

---

## Phase 11 — Notifications, WhatsApp and marketing

As built (ADR-016). Customer routes take `?salon=`; the customer comes from the signed-in account only. Staff routes use the token's salon.

| Method | Path | Auth | Perm / feature | Idem | Notes |
|---|---|---|---|---|---|
| GET | `/customer/notifications?salon&cursor?` | customer | own | | My centre, newest first, 20 per page; `meta.next_cursor`, `meta.unread`. Items: `id, event, title, body, link, read, created_at` (text already rendered in my language) |
| GET | `/customer/notifications/unread?salon` | customer | own | | `{unread}` for the bell |
| POST | `/customer/notifications/{id}/read?salon` · `/read-all` | customer | own | | Another customer's id is 404 |
| GET / PUT | `/customer/communication-consents?salon` | customer | own | | `{whatsapp_available, whatsapp_updates, whatsapp_offers, sms_offers}`; each change appends to the consent ledger (source `app`) |
| GET | `/staff/notifications?cursor?` · `/unread` | staff | own | | Same shapes; links are app paths (`/booking/{id}`, `/me/schedule`, `/time-off`) |
| POST | `/staff/notifications/{id}/read` · `/read-all` | staff | own | | |
| POST | `/staff/customers/{customer}/communication-consent` | staff | CustomerPolicy `update` | | `{channel: whatsapp\|sms\|email, scope: all\|marketing, granted}` — consent given in person, recorded with the staff member |
| GET | `/webhooks/whatsapp` | none | `hub.verify_token` | | Meta's verification handshake |
| POST | `/webhooks/whatsapp` | `X-Hub-Signature-256` | | ✓ (event keys) | Statuses (sent / delivered / read / failed, forward only) and inbound messages (24 h window, STOP / START); 401 on a bad signature; processed in a queued job |
| GET | `/c/{token}` (root domain, web) | none | | | Records the first click on a marketing link, then redirects to `smartbarber://salon/{slug}` |

Dashboard (session, `feature:marketing` unless noted):
- `/marketing` (campaigns), `/marketing/campaigns/{c}` (editor, report), `POST /marketing/campaigns`, `PUT …/{c}`, `POST …/{c}/{submit|approve|reject|cancel}`, `GET …/{c}/report` — `campaign.view` / `campaign.create` / `campaign.approve`.
- `/marketing/segments` (+ `POST preview` for the live count and reachable-by-channel counts, `POST`, `PUT`, `DELETE`).
- `/marketing/offer-codes` (`GET`, `POST`, `PUT`); POS: `POST /pos/orders/{order}/offer-code`.
- `/marketing/automations` (`GET`, `POST`, `PUT`, `POST …/{rule}/approve`).
- `/notifications/feed`, `POST /notifications/{id}/read`, `POST /notifications/read-all` — the bell (any signed-in user, their own).
- `/settings/notifications` (`PUT …/channels`, `PUT …/templates`) — `notification.templates.manage`.
- `/settings/whatsapp` (`PUT`, `POST …/sync`) — `feature:whatsapp`, `whatsapp.settings.manage`.

Scheduled: `marketing:dispatch` (every minute), `marketing:automations` (daily 11:05), `notifications:membership-expiring` (daily 10:05).

Error codes: `CAMPAIGN_INVALID_TRANSITION` (409), `CAMPAIGN_INCOMPLETE` (422), `CAMPAIGN_SELF_APPROVAL` (403), `OFFER_CODE_INVALID` (422), `OFFER_CODE_USED_UP` (409).

---

## Phase 12 — Analytics and the business assistant

As built (ADR-017). Dashboard routes on the salon subdomain (session). Filters everywhere: `range` = `today|7d|30d|month|year|custom`, `from`, `to` (Y-m-d, at most 366 days), `branch` (public id within the user's analytics branches).

| Method | Path | Perm / feature | Notes |
|---|---|---|---|
| GET | `/` | `dashboard.view` | Inertia `Dashboard`: `analytics` (tiles, charts, `can`, `scope`, `computed_at`) and `filters`. Without `analytics.view`: `analytics.can.view = false`, no numbers. Money keys only with `analytics.financial` |
| GET | `/reports` | `analytics.view` | Inertia `Reports/Index`: the team table and up to 20 services |
| GET | `/reports/export.csv` | `analytics.export` | One row per day: money columns (in major units, header `revenue_QAR` …) only with `analytics.financial`, then bookings, minutes, customers, utilisation %. UTF-8 with BOM |
| GET | `/assistant` | `assistant.use`, `assistant` | Inertia `Assistant/Index`: my conversations (50 latest), `usage` |
| GET | `/assistant/conversations` | same | My conversations; `meta.usage` |
| GET | `/assistant/conversations/{id}` | same (checked in the controller) | Messages: `id, role, status (pending\|done\|failed), content, sources [{metric, from, to, branch}], suggestions [{label, action, url}], error, created_at`. Another user's id is 404 |
| DELETE | `/assistant/conversations/{id}` | same | |
| POST | `/assistant/messages` | same, `throttle:20,1` | `{question (2–500), conversation?, locale?}` → 202 `{conversation, question, reply}`; the reply is answered by a queued job. 429 `ASSISTANT_DAILY_LIMIT` / `ASSISTANT_MONTHLY_LIMIT`, 409 `ASSISTANT_BUSY`, 503 `ASSISTANT_UNAVAILABLE` |
| GET | `/assistant/messages/{id}` | same (checked in the controller) | Poll one reply |

Assistant tools (server-side only; the model picks them): `revenue_by_period`, `bookings_summary`, `top_services`, `barber_performance`, `busiest_hours`, `customer_mix`, `inactive_customers`, `loyalty_summary`, `membership_summary`, `suggest_action`.

Scheduled: `analytics:aggregate` every 15 minutes (yesterday and today; `--from`, `--to`, `--salon` to backfill).

---

## Phase 13 — Inventory and commissions

As built (ADR-018). Dashboard routes on the salon subdomain (session); inventory needs the `inventory` feature, commissions the `commission` feature. Branch-scoped permissions answer 404 for a branch outside the user's scope.

| Method | Path | Perm | Notes |
|---|---|---|---|
| GET | `/products/lookup?code&branch?` | `inventory.view` or `pos.access` | Barcode or SKU → product (+ `on_hand` at the branch with `inventory.view`); 404 `PRODUCT_NOT_FOUND` |
| GET | `/inventory?branch?` | `inventory.view` | Inertia `Inventory/Index`: every product with on hand, threshold, low flag; `can` |
| GET | `/inventory/movements?branch&product?` | `inventory.view` (branch) | The ledger, newest first, 100 rows |
| POST | `/inventory/adjustments` | `inventory.adjust` (branch) | `{branch, product, quantity (±), reason}`; 409 `STOCK_INSUFFICIENT` below zero |
| POST | `/inventory/service-use` | `inventory.adjust` (branch) | `{branch, product, quantity}` (may go below zero) |
| POST | `/inventory/transfers` | `inventory.transfer` (both branches) | `{from, to, product, quantity, note?}` → `{out, in}` sharing a `transfer_group` |
| PUT | `/inventory/thresholds` | `inventory.manage` (branch) | `{branch, product, threshold \| null}` |
| GET | `/inventory/purchase-orders` | `purchase_order.manage` | Inertia page: orders, suppliers, branches, products |
| GET | `/inventory/purchase-orders/{po}` | same (checked inside) | With lines (ordered, received, unit cost) |
| POST / PUT | `/inventory/purchase-orders[/{po}]` | same | Save a draft `{branch, supplier, expected_on?, notes?, lines[{product, quantity, unit_cost}]}` |
| POST | `/inventory/purchase-orders/{po}/order\|cancel\|receive` | same | `receive {lines[{product, quantity}]}`; 409 `INVENTORY_INVALID_TRANSITION` |
| POST / PUT | `/inventory/suppliers[/{id}]` | same | `{name, contact_name?, phone?, email?, notes?}` |
| GET | `/inventory/stocktakes` · `/{id}` | `inventory.view` (branch) | Counts; one with lines and the variance `report` |
| POST | `/inventory/stocktakes` | `stocktake.perform` (branch) | Start; 409 `STOCKTAKE_OPEN` |
| PUT | `/inventory/stocktakes/{id}/counts` | same | `{counts[{product, counted \| null}]}` |
| POST | `/inventory/stocktakes/{id}/complete\|cancel` | same | Complete posts the variances |
| GET | `/commissions` | `commission.view` | Inertia: statements (own for barbers, their branches' barbers for branch managers), barbers, `can` |
| GET | `/commissions/statements/{id}` · `/pdf` | `commission.view` (checked inside) | Detail with lines and deductions; the PDF |
| POST | `/commissions/statements` | `commission.statement.approve` | `{barber, from, to}` builds or refreshes a draft (≤ 62 days, no overlap; 422 `COMMISSION_PERIOD_INVALID`) |
| POST | `/commissions/statements/{id}/deductions` · DELETE `/commissions/deductions/{id}` | same | `{amount, reason}` on drafts only |
| POST | `/commissions/statements/{id}/approve` | same | Approves and locks; later changes → 409 `COMMISSION_STATEMENT_LOCKED` |
| GET | `/commissions/export.csv?from&to&approved_only?` | same | Payroll CSV (default: this month, approved only) |
| GET | `/commissions/rules` · POST · PUT `/{id}` | `commission.rules.manage` | Rules (with `level`); 422 `COMMISSION_RULE_INVALID` |
| PUT | `/commissions/tips-share` | same | `{tips_share_bp}` |

Staff app (`/api/v1/staff`): `GET products/lookup?code&branch?`; `POST inventory/service-use` (`inventory.adjust`, Idempotency-Key honoured); `GET me/commissions` (this month so far + my statements) and `GET me/commissions/{id}` (another barber's is 404).

Events: `PosOrderRefunding` (new, inside the refund transaction); notification `inventory.low_stock` (staff, in-app and email).

---

## Dashboard (Inertia web routes), phases 1–6

These routes call the same Actions as the API. They are listed so permissions get tested on them too. All live under `{slug}.smartbarber.app`.

| Ph | Area | Routes (resourceful unless noted) | Perm |
|---|---|---|---|
| 1 | Auth | `login`, `two-factor`, `forgot-password`, `reset-password`, `logout` | — |
| 1 | Shell | `/` dashboard, `/dev/components` (local and staging only) | `dashboard.view` |
| 2 | Settings | `/settings/salon` (show, update; the booking policy is part of this form), `/settings/salon/images/{logo\|cover}` | `salon.settings.*` |
| 2 | Branches | `/branches` index, store, update (details and hours in one form), `/branches/{b}/status`; `/closures` store, `/closures/{c}` destroy | `branch.*` |
| 2 | Staff | `/staff` index; `/staff/invitations` store, `{i}/resend`, `{i}` destroy (revoke); `/staff/{m}/access` (roles and branches); `/staff/{m}/status`; `/barbers/{b}/profile`; public `/invitations/{token}` show and accept | `staff.*` |
| 2 | Schedules | `/schedules` (weekly grid), `/schedules/{barber}` update, `/schedules/{barber}/overrides` store, `/schedule-overrides/{o}` destroy; `/time-off` index and store, `/time-off/{r}/decision`, `/time-off/{r}/cancel` | `schedule.*`, `timeoff.*` |
| 2 | Audit | `/audit-log` (filter by event group, cursor pages) | `audit_log.view` |
| 3 | Catalog | `/services` (page with Services, Add-ons, Bundles tabs); `/service-categories` store, `order` (reorder), `{c}` update and destroy (empty only); `/services` store, `{s}` update, `{s}/image`, `{s}/branches/{b}` (availability and price), `{s}/barbers`, `{s}/addons`; `/service-addons`, `/service-bundles` store and update | `service.view`, `service.manage`, `service.price.update` |
| 4 | Calendar | `/calendar` (day and week page); JSON: `/calendar/events`, `/calendar/slots`, `/calendar/quote`; `/bookings` list page; JSON: `/bookings` store, `/bookings/{b}` show, `/bookings/{b}/reschedule`, `/bookings/{b}/cancel`, `/bookings/{b}/{confirm\|arrive\|start\|complete\|no-show}`; `/customers/search`, `/customers` (quick create) | `booking.*`, `customer.view`, `customer.create` |
| 4 | Bookings | `/bookings` index; store, reschedule, cancel, status actions (JSON responses for drawer and drag) | `booking.*` |
| 4 | Customers | `/customers` index, show, store, update | `customer.*` |
| 6 | POS | `/pos` (screen); JSON `/pos/orders` store, `{o}` show, `{o}/items` store, `{o}/items/{i}` update and destroy, `{o}/customer`, `{o}/discounts` store, `{o}/discounts/{d}` destroy, `{o}/complete` (Idempotency-Key), `{o}/payment-link`, `{o}/refunds` (Idempotency-Key), `{o}/void` | `pos.*`, `payment.*` |
| 6 | Shifts | `/cash-shifts` index, store (open), `{s}/movements` (paid in/out), `{s}/close`, `{s}/report` | `cash_shift.*` |
| 6 | Invoices | `/invoices` index; `/invoices/{i}/pdf`, `/receipt`, `/send`; `/sales/{order}` (JSON for the drawer) | `invoice.*` |
| 6 | Reports | `/reports/sales` (by method, by barber, refunds) | `report.sales.view` |
| 6 | Products | `/products` index, store, update; `/product-categories` store | `inventory.view`, `inventory.manage` |
| 6 | Settings | `/settings/pos` show and update (payment methods, discount threshold, barber checkout) | `payment_method.manage`, `salon.settings.update` |
| 6 | Payment methods | `/settings/payment-methods` | `payment_method.manage` |
| 9 | AI Hair Studio | `/ai-studio` show and update (try-ons per customer per day, days to keep originals; this month's succeeded / failed / in-progress counts against the plan limit). Feature `ai_studio` | `ai_studio.manage` |

## Error codes introduced in phases 1–6 (non-exhaustive)

`VALIDATION_FAILED`, `UNAUTHENTICATED`, `FORBIDDEN`, `NOT_FOUND`, `RATE_LIMITED`, `OTP_INVALID`, `OTP_EXPIRED`, `OTP_TOO_MANY_ATTEMPTS`, `TWO_FACTOR_REQUIRED`, `SALON_SELECTION_REQUIRED`, `SALON_SUSPENDED`, `FEATURE_NOT_AVAILABLE`, `IDEMPOTENCY_KEY_REQUIRED`, `IDEMPOTENCY_KEY_REUSED` (same key, different body), `IDEMPOTENCY_IN_PROGRESS`, `BOOKING_SLOT_TAKEN`, `BOOKING_OUTSIDE_HOURS`, `BOOKING_LEAD_TIME`, `BOOKING_TOO_FAR_AHEAD`, `BOOKING_INVALID_TRANSITION`, `BOOKING_CANCEL_WINDOW_PASSED`, `BARBER_NOT_ELIGIBLE`, `SERVICE_UNAVAILABLE_AT_BRANCH`, `POS_ORDER_NOT_DRAFT`, `POS_DISCOUNT_NEEDS_APPROVAL`, `PAYMENT_AMOUNT_MISMATCH`, `REFUND_EXCEEDS_PAID`, `CASH_SHIFT_NOT_OPEN`.

## Phase 14 — Billing and the Super Admin console

As built (ADR-019). Salon routes are on the salon subdomain (session); console routes on `admin.{domain}` (`platform` guard, 2FA mandatory). Writes on the salon side stay allowed while suspended only for the `billing.*` and `support-access.*` routes, sign-out and language (otherwise 423 `SALON_READ_ONLY`).

**Salon dashboard**

| Method | Path | Perm | Notes |
|---|---|---|---|
| GET | `/settings/billing` | `billing.view` | Inertia `Settings/Billing`: subscription, plans, add-ons, usage meters, invoices, credit, `canManage` |
| GET | `/settings/billing/preview?plan&months` | `billing.manage` (checked inside) | Proration preview `{lines, net, period_restarts, remaining_days, period_days, blocked}` |
| GET | `/settings/billing/invoices/{id}/pdf` | `billing.view` (checked inside) | This salon's invoices only (another salon's → 404) |
| POST | `/settings/billing/start` | `billing.manage` | `{plan, months, coupon?}` → a trial the first time, else a paid start; 409 `BILLING_SUBSCRIPTION_EXISTS` |
| POST | `/settings/billing/convert` | same | End the trial now; first invoice |
| POST | `/settings/billing/change` | same | `{plan, months}` → `{subscription, invoice \| null, credit}`; 409 `BILLING_PLAN_LIMIT_EXCEEDED` / `BILLING_INVALID_TRANSITION` |
| POST · DELETE | `/settings/billing/addons` · `/addons/{id}` | same | `{addon}`; prorated charge / credit |
| POST | `/settings/billing/coupon` | same | `{code}`; 422 `COUPON_INVALID` |
| POST | `/settings/billing/cancel` · `/resume` | same | Cancel at period end / withdraw |
| POST | `/settings/billing/invoices/{id}/pay` | same | → `{redirect_url}` (gateway checkout); 409 `INVOICE_NOT_PAYABLE` |
| GET | `/settings/support-access` | `salon.settings.view` | Inertia: every support session with admin, reason, times |
| GET | `/support-access/{token}` | — (one-time link) | Signs the admin in as the owner; 410 `IMPERSONATION_INVALID` (web: redirect + message) |
| POST | `/support-access/end` | session | Ends the support session and signs out |

Shared Inertia prop `account`: `{status, readOnly, trialEndsAt, graceEndsAt, endsAt, openInvoice, impersonation}` for the banners.

**Super Admin console** (`admin.{domain}`)

| Method | Path | Notes |
|---|---|---|
| GET | `/` | Inertia `Platform/Overview` — metrics from queries only |
| GET | `/salons?q&status&page` · `/salons/{id}` | Search; detail (subscription, meters, features, invoices, credit, notes, support sessions, recent audit) |
| POST | `/salons/{id}/subscription` | `{plan, months, trial}` |
| POST | `/salons/{id}/subscription/change` · `/status` · `/addons` | `{plan, months}` · `{status: active\|suspended, reason}` · `{addon, action: add\|remove}` |
| PUT | `/salons/{id}/overrides` | `{features: {key: on\|off\|plan}, limits: {key: n \| null \| 'plan'}}` |
| POST | `/salons/{id}/credits` · `/notes` | `{amount, note}` · `{body}` |
| POST | `/salons/{id}/impersonate` | `{reason ≥ 10}` → `{redirect_url, expires_in}` (throttled 10/min) |
| GET · POST · PUT | `/plans` · `/plans/{id}` · `/addons[/{id}]` | Catalog; editing features/limits re-computes subscribers |
| GET | `/subscriptions?status` · `/invoices?status&overdue` | Lists |
| POST | `/invoices/{id}/mark-paid` · `/void` · GET `/pdf` | `{note}` · `{reason}` |
| GET · POST · PUT | `/coupons` · `/coupons/{id}` | Create; then only `{is_active}` |
| GET · PUT | `/settings` | Due days, grace days, suspend days, reminder days, tax, support email |
| GET | `/audit-log?event&salon&impersonated&cursor` · `/health` | Global audit; provider health (last 24 h) |

**Customer API:** `GET /salons/{salon}`, `GET /branches/{branch}` and the salon summaries (home, my salons) carry `accepting_bookings`. `POST /customer/bookings` and joining the queue answer 403 `SALON_SUSPENDED` while suspended. **Staff API:** reads work while suspended; writes answer 423 `SALON_READ_ONLY`. **Webhooks:** platform invoice checkouts reuse `POST /webhooks/payments/{provider}`.

Commands: `billing:run` (daily 03:10 UTC), `billing:usage-check` (hourly :25). Notifications: `billing.*` (owners: in-app, email) and `security.support_access`.

## Phase 16 — Wallet stamp cards and nearby alerts

As built (ADR-021). Customer routes take `?salon={slug}` and the customer from the token; the tenant never comes from the body. Every route checks the `wallet_cards` / `nearby_alerts` add-on. Customer reads answer `available: false`. Writes answer 409 `WALLET_NOT_AVAILABLE` / `NEARBY_NOT_AVAILABLE`, or 403 `FEATURE_NOT_AVAILABLE` on the staff API.

**Customer API** (`/api/v1/customer`, `auth:customer`)

| Method | Path | Notes |
|---|---|---|
| GET | `/wallet?salon` | `{available, card \| null, links {web, apple \| null, google \| null} \| null}`. `card` is `PassView`: stamps, required, left, visits, rewards, reward_label, design, code, url, active, apple_added, google_added |
| POST | `/wallet?salon` | Creates the card on first use (idempotent: one per program and customer; `Idempotency-Key`) |
| GET | `/nearby?salon` | `{available, consent, zones[]}`. Zones `{id, lat, lng, radius_m}` only after opt-in |
| PUT | `/nearby/consent?salon` | `{granted, platform?: ios\|android}` → same shape; 409 `NEARBY_NOT_AVAILABLE` when opting in without the add-on |
| POST | `/nearby/entries?salon` | `{zone, event_id ([A-Za-z0-9_-] ≤ 64), lat?, lng?}` → `{id, notified}`. Idempotent on `event_id`; throttled 30/min per customer. The skip reason stays on the server |
| POST | `/nearby/events/{event}/opened?salon` | The welcome was opened (attribution) |

**Staff API** (`/api/v1/staff`, permission `wallet.stamp`)

| Method | Path | Notes |
|---|---|---|
| POST | `/wallet/scan` | `{code}`: the card URL from the QR or the desk code → `PassView` |
| POST | `/wallet/passes/{pass}/stamp` | `Idempotency-Key`; 409 `WALLET_ALREADY_STAMPED` (one per customer per day) |

**Public**
- `GET /w/{token}`: the web card on the root domain; throttled.
- `GET /w/{token}/pass.pkpass`: Apple Wallet pass; 503 `WALLET_PROVIDER_OFF` when Apple is not set up.
- `GET /w/{token}/google`: redirects to "Save to Google Wallet".
- `GET /w/{token}/strip.png` and `/icon.png`.
- PassKit web service at `/api/v1/wallet/v1/…`: devices/registrations, passes, log. It uses the `ApplePass {token}` header and answers bare 401/404/400 as Apple expects.

**Salon dashboard** (permissions in brackets)
- `GET /wallet` [`loyalty.view`]: Inertia `Wallet/Index`.
- `PUT /wallet/programs/{program}/design` [`loyalty.manage`].
- `POST /wallet/logo` and `GET /wallet/logo` [`loyalty.manage`].
- `POST /wallet/scan` and `POST /wallet/passes/{pass}/stamp` [`wallet.stamp`].
- `GET /nearby` [`loyalty.view`]: Inertia `Nearby/Index`, with the report `?range=7|30|90`.
- `PUT /nearby/settings` and `PUT /nearby/branches/{branch}/zone` [`loyalty.manage`]: 422 `NEARBY_OUTSIDE_LIMITS` above the platform caps.

**Super Admin** (`admin.{domain}`)
- `GET /wallet`.
- `PUT /wallet/apple`: multipart `.p12`, password, WWDR, pass type id, team id.
- `PUT /wallet/google`: issuer id and service-account JSON.
- `POST /wallet/test/{apple|google}`: 10/min.
- `PUT /wallet/nearby`: platform caps for radius, per day, per week and minimum gap.

Notification: `nearby.welcome` (push + in-app, link `smartbarber://book?nearby={event}`). Queued jobs: `RefreshWalletPass` and `RefreshProgramPasses`.
