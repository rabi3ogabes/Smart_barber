# ADR-016 — Notifications hub, WhatsApp and marketing

Status: Accepted (2026-11-28) · Phase 11 · The defaults below are settings or per-campaign fields, so a salon can change them without a release. **Real delivery needs credentials** (FCM, the salon's WhatsApp Business account, a mailer); until then every send is decided, logged and tested, and the fakes record it.

## Context
Phase 11 turns the `NotificationChannel` stub (used since Phase 4) into real delivery, adds WhatsApp on Meta's official Cloud API, and lets salons market to their customers. All three touch trust and law: a message must never reach someone who didn't agree to it, a "STOP" must work at once, and marketing must not be sent by one person on a whim or to the same customer every day. Every provider call is external, so it runs in a queued job behind an interface (rule 9).

## Decisions

### 1. One service, one catalogue of events
- **The catalogue** (`NotificationCatalog::EVENTS`) lists every event with its audience (customer or staff), its preference category, its default channels and its deep link:
  - **Customers:** `booking.confirmed`, `booking.rescheduled`, `booking.cancelled`, `booking.reminder_24h`, `booking.reminder_2h`, `queue.you_are_next`, `queue.called`, `smart.rebooking_due`, `membership.expiring`, `loyalty.reward_ready`, `pos.receipt`, `marketing.campaign`.
  - **Staff:** `staff.new_booking` (app bookings, to the barber), `staff.time_off_requested` (to everyone holding `schedule.update`), `staff.time_off_decided` (to the barber).
- **`NotificationService`** implements the existing `NotificationChannel` contract, so earlier phases' calls (reminders, queue, rebooking) needed no change. Listeners wire the rest: booking confirm, reschedule and cancel (not for queue walk-ins or past bookings), reward ready, receipt, and a daily `notifications:membership-expiring` (3 days before, 10:05).
- **Every channel gets its own `notification_logs` row** — sent, failed or suppressed with a reason — and its own queued `SendNotification` job (queue `notifications`, 4 tries, backoff 30 s / 2 min / 10 min). After the last try the log is marked failed with the provider's error; the customer never sees it.
- **No duplicates.** A caller can pass a `dedupe` key (e.g. the booking and its reminder kind). If a log with that key exists, nothing is sent again.

### 2. Who gets what: the router
Channels come from the salon's setting `notifications.channels` (dashboard → Settings → Notifications), defaulting to the catalogue. For each channel, the router checks in this order and records the first reason that stops it:

1. `anonymised` — the customer was deleted (Phase 5 erasure).
2. `preference_off` — the customer turned the category off in the app (booking updates, reminders, offers; offers are **off by default**).
3. `no_app` / `no_device` / `no_address` — no app account, no push token, no phone or email.
4. `no_consent` / `opted_out` — see section 3.
5. `feature_off` / `not_configured` — WhatsApp isn't in the plan or no active account.
6. `outside_24h_window` — WhatsApp without an approved template (section 3).

In-app always lands in the centre when the customer has the app and the preference allows it. Staff alerts follow the same path for users (push to their devices, in-app, email).

### 3. Consent, STOP and the 24-hour window
- **An append-only ledger** (`communication_consents`): channel (whatsapp, sms, email), scope (`all` or `marketing`), opt in or out, source (app, keyword, staff, import) and who recorded it. The latest row wins; nothing is edited.
- **WhatsApp and SMS need an explicit opt-in.** Updates need `whatsapp/all`; marketing needs a marketing opt-in and no later opt-out of either scope. Customers choose in the app (Profile → Notifications: "Booking updates on WhatsApp", "Offers on WhatsApp", "Offers by SMS"); reception can record a choice made in person.
- **STOP and START.** An inbound WhatsApp message that is just STOP, UNSUBSCRIBE, إيقاف or إلغاء (with or without hamza) records an opt-out of everything on WhatsApp at once; START, SUBSCRIBE or ابدأ records an opt-in. Every later message is suppressed as `opted_out`.
- **The 24-hour rule.** Outside the customer-service window Meta only allows approved templates. So:
  - an event with an **approved template** for the customer's language is sent as that template, with the variables as parameters;
  - without one, **free-form text is sent only while the window is open** (an inbound message in the last 24 hours, kept on `whatsapp_contacts`);
  - **marketing never** goes as free-form text.

### 4. WhatsApp on the official Cloud API
- **Per-salon sender.** Each salon connects its own WhatsApp Business number (`whatsapp_accounts`: WABA id, phone number id, display number). The access token is stored with Laravel's encrypted cast and never shown again.
- **Templates are synced, not typed.** `SyncWhatsAppTemplates` reads the account's templates from Meta (name, language, category, status, components, parameter count) on save and on "Sync now". Only `approved` ones can be chosen.
- **Webhooks** (`/api/v1/webhooks/whatsapp`):
  - **GET** answers Meta's verification with `WHATSAPP_VERIFY_TOKEN`.
  - **POST** checks `X-Hub-Signature-256` (HMAC-SHA256 with `WHATSAPP_APP_SECRET`) and queues `ProcessWhatsAppWebhook`; bad signatures get 401.
  - **Idempotent:** each status or message has a key in `whatsapp_webhook_events`; a repeat does nothing.
  - **Monotonic:** sent → delivered → read only move forward; a late "delivered" after "read" is ignored. Failures record Meta's error.
- **The provider** sits behind `WhatsAppProvider` (`CloudApiWhatsAppProvider`; the fake records sends). Push uses `PushProvider` (`FcmPushProvider`, FCM HTTP v1 with a service-account JWT). SMS stays on the log provider until a gateway is chosen.

### 5. Templates, languages and RTL
- **Wording** is per event, channel and language (`notification_templates`). The salon's own wording overrides the default in `lang/{ar,en}/notifications.php`; clearing it restores the default.
- **Placeholders** are `{{name}}`, `{{date}}`, `{{time}}`, `{{barber_name}}`, `{{salon_name}}`, `{{services}}`, … filled from the booking, entry, reward, invoice or membership by `VariableEnricher`. Dates and times are in the branch's time zone and the customer's language.
- **Arabic and mixed text.** In Arabic, each filled value is wrapped in Unicode isolates (FSI … PDI), so an English name, a phone number or "QAR 60.00" can't flip the sentence's direction. A template that is only one placeholder isn't wrapped. WhatsApp template parameters get the same treatment.
- **The customer's language** is their saved locale (Arabic or English), else their app account's, else Arabic.

### 6. Marketing: segments, campaigns and approval
- **Segments** are a typed rule tree, `{match: all|any, rules: [{field, op, value}]}`, validated on the server (`SegmentRules`). Fields: last visit, inactive days, visit count, total spent, favourite service, branch, barber, membership (any / none / a plan), loyalty points, birthday within N days, tag, language. The builder shows the live count and, per channel, how many can actually be reached with consent.
- **Campaigns** carry: channel, the message in Arabic and English (or an approved WhatsApp template and its parameters), a segment (or everyone), an optional offer code, an optional schedule, an optional variant B, a frequency cap and an attribution window.
- **Maker-checker.** Status flow: draft → pending_approval → approved → sending → sent (or cancelled).
  - Submitting **freezes the rules**. Only drafts can be edited; to change a submitted campaign, the approver sends it back to draft.
  - **Approval needs `campaign.approve`**, and the author can't approve their own campaign — unless they are the owner (a one-person salon still has to be able to send). Self-approval otherwise gives 403 `CAMPAIGN_SELF_APPROVAL`.
  - The approver can send it back with a reason.
- **Sending** (`marketing:dispatch`, every minute) picks approved campaigns whose time has come, resolves the audience once and creates `campaign_recipients`:
  - **Frequency cap:** anyone who received marketing (queued or sent, any campaign) in the last `frequency_cap_days` (*default 7*) is `capped`.
  - **Consent:** the router's reasons apply per recipient and are stored (`suppressed` + reason).
  - **Throttled batches:** `SendCampaignBatch` sends `marketing.batch_size` (*default 50*) at a time, `marketing.batch_delay_seconds` (*default 60*) apart, so a provider limit or a mistake can be stopped by cancelling.
  - **A/B:** with variant B, `crc32(campaign:customer) % 2` picks the version — stable, and roughly half each.
- **Click tracking.** Links in marketing messages go through `/c/{token}` on the root domain, which records the first click and redirects to `smartbarber://salon/{slug}` (the app) — no customer data in the URL.
- **Attribution.** A booking made within `attribution_days` (*default 7*) of a campaign message is attributed to the most recent one. The report shows sent, delivered, read, clicked, bookings and the booked amount, per variant, plus why others weren't sent.

### 7. Offer codes
- **A code is a POS discount rule** (`offer_codes`): fixed amount (minor units) or percent (basis points), optional services, start and end, total uses and uses per customer.
- **At the till** the cashier types the code; the server checks it's live, the limits (counting open drafts too, so two tills can't both take the last use) and the services, and adds a discount with source `offer_code` — one code per sale.
- **Redemptions are recorded when the sale completes** (`offer_code_redemptions`, append-only, one per discount row). Cancelled drafts never count.

### 8. Automation
- **Reactivation rules** (e.g. "inactive 45 days, don't repeat within 90") are saved with a message blueprint. **They need approval like a campaign**, and any edit clears it.
- **Daily** (`marketing:automations`, 11:05) each approved rule creates an approved campaign for that day's matches, skipping anyone the rule reached within `repeat_days`. The same cap, consent and reporting apply.

## Consequences
- \+ No message reaches a customer without their consent, and STOP works on the next message.
- \+ Every attempt — sent, failed or skipped, and why — is in `notification_logs`, so "why didn't I get it?" has an answer.
- \+ Marketing needs two people (or the owner), can't flood anyone, and reports real bookings, not guesses.
- − Real delivery needs the salon's WhatsApp Business account, an FCM service account and a mailer. Until then the fakes log every send.
- − SMS has no real gateway yet; it is decided and logged only.
- − Attribution is "booked within N days of the message", not proof that the message caused it. The report says so.
