# Phase 11 — Notifications, WhatsApp and marketing — Report

Status: **DONE.** Every quality gate passes (section 8).

**Items for you:**
- **Real delivery needs credentials.** Everything is decided, logged and tested, but nothing leaves the server until these are set:
  - **Push:** `FCM_PROJECT_ID` and `FCM_CREDENTIALS` (a Firebase service account).
  - **WhatsApp:** `WHATSAPP_PROVIDER=cloud_api`, `WHATSAPP_APP_SECRET` and `WHATSAPP_VERIFY_TOKEN` (your Meta app). Then each salon connects its own WhatsApp Business number in the dashboard and gets its templates approved by Meta.
  - **Email:** a real `MAIL_MAILER` (it is `log` today).
  - **SMS:** no gateway chosen yet; SMS is decided and logged only. Tell me which provider you want.
- **Defaults I chose** (ADR-016; per salon or per campaign):
  - marketing frequency cap 7 days; attribution window 7 days;
  - batches of 50, one minute apart;
  - membership expiry notice 3 days before;
  - offers off until the customer turns them on; WhatsApp and SMS only after an explicit opt-in.
- **The owner may approve their own campaign.** Anyone else needs a second person with `campaign.approve`. Say if even the owner should need a second approver.
- **Phases 4–11 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Customers (app)**
- **A bell on Home** with the unread count. It opens the **notification centre**: booking confirmations, changes, cancellations and reminders, "you're next" / "your turn", "time for a fresh cut?", membership ending, reward ready, receipts and offers — newest first, in the customer's language.
  - Tapping one marks it read and opens its screen (the booking, the queue, rebooking, rewards). **Mark all read.**
  - Pull to refresh; older ones load as you scroll.
- **Profile → Notifications** gains **WhatsApp and SMS**:
  - "Booking updates on WhatsApp", "Offers on WhatsApp", "Offers by SMS". Each change is saved to the salon's consent ledger; a refused save switches back.
  - If the salon has no WhatsApp number, it says so instead.
- **On WhatsApp:** replying **STOP** (or إيقاف / إلغاء) stops all WhatsApp messages from that salon at once; **START** (or ابدأ) turns them back on.

**Barbers and staff (staff app)**
- **A bell on Today** with the unread count. It refreshes when a booking changes live.
- **The centre:** new bookings made in the app (opens the booking), and decisions on time off (opens my schedule).

**Managers (dashboard)**
- **The header bell** is real: the latest notifications, unread count, mark read, mark all read.
- **Settings → Notifications:**
  - per message, which channels it uses (in-app, push, email, WhatsApp, SMS);
  - the salon's own wording, per channel and language, with the default shown and the variables listed; clearing it restores the default;
  - for WhatsApp, the approved template to use for each message;
  - the last 30 days: sent, skipped (and why) and failed.
- **Settings → WhatsApp:** the Business account id, phone number id, display number and access token (stored encrypted, never shown again); the webhook address to give Meta; the synced templates with their status; **Sync now**.
- **Marketing** (tabs: Campaigns, Segments, Offer codes, Automations):
  - **Segments:** rules on last visit, inactivity, visits, spend, favourite service, branch, barber, membership, loyalty points, birthday, tag and language; match all or any. The count updates live, with how many each channel can actually reach with consent.
  - **Campaigns:** channel, the message in Arabic and English (or an approved WhatsApp template and its parameters), audience, offer code, send time, optional A/B version, frequency cap and attribution window.
    - **Submit for approval → Approve / Send back with a reason → sending → sent.** The author can't approve their own (except the owner). Cancel at any point before it finishes.
    - **Results:** audience, sent, delivered, read, clicked, bookings and the amount booked, per version; and how many weren't sent and why (no consent, capped, failed).
  - **Offer codes:** percent or amount, services, dates, total uses, uses per customer; how many used.
  - **Automations:** "Win back inactive customers" (e.g. 45 days), not repeated within N days; needs approval, and again after any edit. It creates a campaign each day for the new matches.
- **POS:** the discount dialog accepts an **offer code**; the server checks it and applies the discount.

## 2. Rules, as enforced (ADR-016)

| Rule | Where |
|---|---|
| Every send is a queued job per channel with retries (4 tries: 30 s, 2 min, 10 min) and a log row: sent, failed (with the error) or suppressed (with the reason) | `NotificationService`, `SendNotification` |
| Channels per event come from the salon's settings; the customer's app preferences apply on top (offers off by default) | `NotificationRouter`, `NotificationCatalog` |
| WhatsApp / SMS need an explicit opt-in; marketing needs a marketing opt-in; STOP opts out of everything on WhatsApp at once | `ConsentLedger` (append-only), `ProcessWhatsAppWebhook` |
| WhatsApp uses an approved template; free-form text only inside the 24-hour window, never for marketing | `NotificationRouter::whatsapp` |
| The same message is never sent twice for the same dedupe key (e.g. a booking's reminder) | `NotificationService` |
| Arabic values are wrapped in Unicode isolates so mixed text keeps its direction | `TemplateRenderer`, `SendNotification` (WhatsApp params) |
| Webhooks: signed (HMAC-SHA256), idempotent per event, statuses only move forward | `WhatsAppWebhookController`, `ProcessWhatsAppWebhook` |
| Campaigns send only after approval by someone with `campaign.approve` who isn't the author (the owner excepted); rules freeze at submit; only drafts can be edited | `ManageCampaigns`, `CampaignController` |
| Nobody gets marketing more than once per `frequency_cap_days`, across all campaigns | `DispatchCampaigns` |
| Throttled batches; A/B split is stable per customer | `SendCampaignBatch`, `DispatchCampaigns` |
| A booking within `attribution_days` of a campaign message is attributed to the latest one | `AttributeBooking` |
| Offer codes: live, within total and per-customer limits (open drafts count), one per sale; redemptions recorded when the sale completes | `OfferCodes` |
| Automations need approval (cleared by edits), run daily, and skip people reached within `repeat_days` | `RunAutomationRules` |
| Tenant isolation | `BelongsToSalon` on 12 new models, all in the isolation dataset |

## 3. Files created

| Area | Files |
|---|---|
| Migrations | `2026_12_07_000100_create_notification_tables`, `2026_12_07_000200_create_marketing_tables` |
| Notification module (L7) | `NotificationService`, `NotificationServiceProvider`; `Models/{NotificationTemplate, NotificationLog, InAppNotification, CommunicationConsent, WhatsAppAccount, WhatsAppTemplate, WhatsAppContact}`; `Support/{NotificationCatalog, NotificationRouter, ConsentLedger, Recipient, TemplateRenderer, VariableEnricher, InAppPresenter}`; `Jobs/{SendNotification, ProcessWhatsAppWebhook, SyncWhatsAppTemplates}`; `Senders/{ChannelSender, InAppSender, PushSender, EmailSender, SmsSender, WhatsAppChannel}`; `Providers/{FcmPushProvider, CloudApiWhatsAppProvider}`; `Mail/NotificationMail` + `resources/views/mail/notification.blade.php`; `Listeners/NotificationListeners`; `Actions/NotifyExpiringMemberships`; controllers `Api/{CustomerNotificationController, StaffNotificationController, WhatsAppWebhookController}`, `Web/{NotificationSettingsController, WhatsAppSettingsController}` (the dashboard bell reuses the staff controller on the session); `routes/{api, web}.php` |
| Marketing module (L8) | `Models/{Segment, Campaign, CampaignRecipient, OfferCode, OfferCodeRedemption, AutomationRule}`; `Support/{SegmentRules, Reachability, CampaignReport, CampaignPresenter}`; `Actions/{ManageCampaigns, DispatchCampaigns, OfferCodes, RunAutomationRules}`; `Jobs/SendCampaignBatch`; `Listeners/AttributeBooking`; controllers for campaigns, segments, offer codes, automations and clicks; `MarketingServiceProvider` |
| Lang | `lang/{en,ar}/notifications.php` (the default wording) |
| Dashboard | `Components/Layout/NotificationBell.vue`, `Components/Marketing/{MarketingTabs.vue, types.ts}`, `Pages/Marketing/{Campaigns, Campaign, Segments, OfferCodes, Automations}.vue`, `Pages/Settings/{Notifications, WhatsApp}.vue` |
| sb_api | `models/notifications.dart`, `repositories/notification_repository.dart` (`NotificationRepository.customer/.staff`, `ConsentRepository`) |
| sb_ui | `widgets/sb_notification_tile.dart` (`SbNotificationTile`, `SbBellButton`) |
| Customer app | `features/notifications/notifications_screen.dart` |
| Staff app | `features/notifications/notifications_screen.dart` |
| Tests | `tests/Feature/Notification/NotificationHubTest.php`, `tests/Feature/Marketing/MarketingTest.php`; customer `test/notifications_test.dart`; staff `test/notifications_test.dart`; sb_api `NotificationRepository` group |
| Docs | `adr/016-notifications-whatsapp-marketing.md`, this report |

## 4. Files modified

- **Core:**
  - `WhatsAppProvider` gains `name`, `sendTemplate`, `sendText` and `templates`, with a `WhatsAppSender` value object; the fake records sends.
  - `ErrorCode`: 5 marketing codes with AR/EN messages.
  - `Menu`: phase 11 shipped (Marketing), plus Notifications and WhatsApp under Settings.
  - `HandleInertiaRequests` shares the unread count.
  - `config/smartbarber.php` and `.env.example`: FCM and WhatsApp settings.
  - `routes/console.php`: `marketing:dispatch`, `marketing:automations`, `notifications:membership-expiring`.
- **Booking:** `SendBookingReminder` passes a dedupe key.
- **Customer:** `CustomerPolicy::update` (used for consent at the counter).
- **POS:** the discount dialog accepts offer codes; `POST /pos/orders/{order}/offer-code`.
- **Dashboard:** `SbTextarea` gains `disabled`; 233 lang keys in each language.
- **Customer app:** the Home bell; `/home/notifications`; WhatsApp/SMS toggles; 15 ARB strings; Home goldens show the bell.
- **Staff app:** the Today bell; `/today/notifications`; 4 ARB strings; Today goldens show the bell.
- **Both apps:** removed golden-diff images that had been committed by mistake under `test/failures/`, and ignored that folder.
- **Tests:** isolation dataset +12 models; customer and staff fixtures answer the unread count and consents.
- **Docs:** `erd.md` §14–15 as built, `modules.md` Notification and Marketing, `api-map.md` Phase 11.

## 5. Migrations

| Table | Purpose |
|---|---|
| `notification_templates` | the salon's own wording per event, channel and language; WhatsApp template name |
| `notification_logs` | one row per channel: status, reason, provider, provider message id, error, variables, rendered text, attempts, timestamps |
| `notifications` | the in-app centres (customers and staff) |
| `communication_consents` | append-only opt-ins and opt-outs per channel and scope, with source and actor |
| `whatsapp_accounts` · `whatsapp_templates` · `whatsapp_contacts` · `whatsapp_webhook_events` | the salon's number (token encrypted), synced templates, the 24-hour window, webhook idempotency |
| `segments` · `campaigns` · `campaign_recipients` | audiences, campaigns with approval, and each recipient's status, variant, click and attributed booking |
| `offer_codes` · `offer_code_redemptions` | codes and their append-only redemptions |
| `automation_rules` | reactivation rules with their message blueprint and approval |

## 6. API endpoints

See `api-map.md` → Phase 11:
- **Customer:** 6 (centre, unread, read, read all, consents get and save).
- **Staff:** 5 (centre, unread, read, read all, consent at the counter).
- **Webhooks:** WhatsApp verify and receive.
- **Web:** the click redirect `/c/{token}`; dashboard pages for marketing, notification settings, WhatsApp, the bell feed, and the POS offer code.

## 7. Screens

Goldens (also the screenshots), at 390 × 844:

| Screen | |
|---|---|
| Customer Home with the bell | [AR](../../apps/customer/test/goldens/home_ar.png), [EN](../../apps/customer/test/goldens/home_en.png) |
| Staff Today with the bell | [EN](../../apps/staff/test/goldens/today_en.png), [AR](../../apps/staff/test/goldens/today_ar.png) |

States:
- **Loading:** skeletons in both centres, the consent section and the dashboard pages.
- **Empty:** "Nothing here yet" (customer), "No notifications" (staff); no campaigns, segments, codes, automations or templates yet.
- **Error:** error with retry in both centres (tested); a refused consent save switches back with a message (tested).
- **Validation:** segment rules, campaign completeness before submit, offer code format and limits, WhatsApp account fields.
- **No permission:** marketing and settings need their permissions and plan features; the author can't approve; another customer's notification is 404.
- **Success:** "Saved", "Wording saved", "Saved. It needs approval before it runs", the bell clearing on "Mark all read".

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **422 tests, 3,103 assertions, all passing** (30 new: 10 hub and WhatsApp, 8 marketing, 12 isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (101 files, 1,399 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **160 Flutter tests passing** (13 new); **both APKs build** |

**The tests the prompt asked for:**
- **Consent and opt-out:**
  - WhatsApp is sent only with the customer's opt-in, from the salon's number, as an approved template; without it the log says `no_consent`.
  - Marketing on WhatsApp needs a marketing opt-in; after STOP nothing more goes on WhatsApp (`opted_out`); START opts back in.
  - The app's preferences are respected (reminders off → `preference_off`), and the same message is never repeated.
  - In the apps: the toggles save to the server and revert when refused; without a WhatsApp number the salon says so.
- **Approval required:** nothing is sent while a campaign awaits approval; a marketing manager (no `campaign.approve`) gets 403; a general manager approving their own campaign gets `CAMPAIGN_SELF_APPROVAL`; sending back returns it to draft; the general manager then approves the marketer's campaign, it sends, and the approval is audited.
- **Frequency cap:** a customer who got one campaign is `capped` for the next within 7 days, across campaigns; the report counts them.
- **Webhook status updates:** a valid signature moves the log to delivered then read; a repeat changes nothing; a late "delivered" doesn't undo "read"; a bad signature is 401; the campaign report shows delivered, read and clicked.
- **Templates RTL:** in an Arabic push, the customer's name, the time and the barber are each isolated (FSI … PDI) inside the salon's own wording; the Arabic default wording isolates every value while English is left untouched; an Arabic customer's WhatsApp template parameters are isolated too.
- **Also covered:**
  - **Hub:** a confirmation goes to in-app and push with a log per channel; a failing provider retries and records the failure; free-form WhatsApp only inside the 24-hour window; managers who approve time off get the request; staff read only their own centre; template sync activates the account.
  - **Marketing:** segments from visit facts with per-channel reach; A/B split and each customer's name and the code in their language; throttled batches; offer codes within their limits at the till; a reactivation rule runs once a day and skips people reached recently; bookings after a message are attributed.
  - **Apps:** the bell count and opening the centre; mark read and follow the link; mark all read; empty; error and retry; the staff bell refreshing on a live booking change; staff links mapped onto staff screens; deep links follow only the app's own scheme.

## 9. Decisions and defaults (ADR-016)

- **One service, one catalogue** of 15 events; each channel gets its own queued job and log row.
- **Suppression order:** anonymised → preference off → no app / device / address → no consent / opted out → feature off / not configured → outside the 24-hour window.
- **Consent:** an append-only ledger; WhatsApp and SMS need an opt-in; STOP and START in Arabic and English.
- **WhatsApp:** the salon's own number on the official Cloud API; templates synced from Meta; free text only inside the window, never for marketing.
- **Arabic:** values isolated with FSI/PDI.
- **Marketing:** maker-checker (the owner may self-approve); rules frozen at submit; cap 7 days; attribution 7 days; batches of 50 every 60 s; stable A/B.
- **Offer codes** are POS discounts, one per sale, redeemed on completion.
- **Automations** need approval and re-approval after edits.

## 10. Known limits and follow-ups

- **Real providers need credentials** (above). SMS has no gateway yet.
- **Email** uses one simple branded layout for every event; richer per-event layouts can follow.
- **Birthday and other automation types** aren't built; only reactivation is.
- **Campaign links** open the salon in the app; links to a specific service or offer screen can follow.
- **Attribution** is "booked within N days of the message", not proof that the message caused it; the report labels it that way.
- **Quiet hours for marketing** aren't enforced beyond the schedule the approver picks; rebooking reminders keep their own quiet hours (Phase 10).
