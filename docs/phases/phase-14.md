# Phase 14 — Billing and the Super Admin console — Report

Status: **DONE.** Every quality gate passes (section 8).

**Items for you:**
- **Set the real prices.** The seeded catalog (Starter / Professional / Enterprise and six add-ons) uses **placeholder prices**: QAR 299 / 599 / 1,299 a month, with 5% / 10% / 17% off for 3 / 6 / 12 months. Change them in the console → Plans & add-ons. The seeder never overwrites edited rows.
- **Defaults I chose** (ADR-019; all editable in the console → System settings):
  - 14-day trial;
  - 7 days to pay;
  - reminders on days 1, 3 and 7 after the due date;
  - grace after 7 days, suspension 7 days later;
  - tax 0% (Qatar has no VAT today).
- **No automatic card charging.** The payment-gateway contract only supports hosted checkout links. Renewals are invoices the owner pays by link, or by bank transfer that you record. Auto-charge needs a recurring gateway; say if you want it next.
- **Existing salons have no subscription ("unbilled") and are unchanged:** no limits, features as set by hand. Use the console → Salons → a salon → Create subscription (trial or paid) to put them on a plan.
- **Changed earlier behaviour:** suspended salons are **no longer hidden** from the customer app. They show "temporarily unavailable" for new bookings and keep history and rewards, as the prompt asks. Staff can still read their day; writes are refused. Three Phase 2–3 tests were updated to the new rule.
- **I did not build self-service sign-up.** Salons are created as before; the console subscribes them.
- **Phases 4–14 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Salon owner — Settings → Plan & billing** (`billing.view`; managing needs `billing.manage` = owner)
- See the plan, status, period, price, coupon and account credit.
- See usage against every limit: branches, staff seats, bookings, AI generations, WhatsApp messages, storage. Each meter is coloured at 80% and 100%; an allowance the plan doesn't include reads "Not in your plan".
- Start a trial, start paying early, change plan or billing period with the server's **proration preview** (lines + amount due or credit). A downgrade the salon doesn't fit is blocked with the reason.
- Add or remove add-ons (prorated), apply a coupon, cancel at period end and undo.
- List invoices with a PDF; pay an open invoice through the gateway link.
- **Banners:** trial ending, invoice overdue, grace period, suspended (read-only), subscription ending, and a support session in progress (with "End support session").
- **Settings → Support access:** every time support signed in, who, as whom, why, and when.

**Customer app**
- For a suspended salon, Home shows a "Temporarily unavailable" card and hides the new-booking entry points (Book now, Book again, popular services, rebooking, queue). The next appointment and its actions stay.
- Booking or joining the queue is refused with a translated message.

**Super Admin console** (`admin.{domain}`, platform guard, 2FA mandatory)
- **Overview** (queries only):
  - MRR and ARR;
  - salons: total, active, suspended, new this month;
  - churn (30 days) and trial conversion (90 days);
  - platform revenue and unpaid invoices;
  - bookings and salon payments volume;
  - AI generations, assistant questions and WhatsApp messages;
  - storage and API requests;
  - subscriptions by status.
- **Salons:**
  - search by name, slug or email; filter by status;
  - salon detail:
    - subscription: create, change, suspend or reactivate with a reason, add-ons;
    - usage meters;
    - feature overrides (on, off, follow the plan) and limit overrides (number, unlimited, plan);
    - invoices: record a transfer, void, PDF;
    - grant credit;
    - support notes;
    - support sessions and recent activity;
    - **Support access** with a reason.
- **Subscriptions** by status; **Invoices** (open, paid, void, overdue).
- **Plans & add-ons:** prices per period, limits, features, trial days, visibility; edits re-compute every subscriber's features.
- **Coupons:** percent or fixed; first invoice, some months or forever; a maximum number of salons, plan restriction and expiry; switch on or off.
- **Global audit log** across salons, with a support-sessions filter.
- **Provider health:** payments, WhatsApp, push, email, AI image, AI text, queue — each configured, test provider, key missing or down — with 24-hour stats.
- **System settings:** dunning days, reminder days, tax, support email.

## 2. Rules, as enforced (ADR-019)
- **Money:**
  - integer minor units;
  - issued invoices are immutable: only status, payment and reminder fields move, and delete throws;
  - mistakes are voided and reissued;
  - credit is an append-only ledger;
  - invoice numbers are gapless (`SB-YYYY-NNNNNN`).
- **Proration:** whole UTC days with exact integer rounding. A positive difference is invoiced now; a negative one becomes credit used first on the next invoice.
- **Lifecycle:** trialing → active → past_due → grace → suspended; payment restores everything. Cancellation takes effect at period end. `billing:run` is idempotent.
- **Features:** computed from plan ∪ add-ons; overrides win.
- **Limits:**
  - hard stop at 100% for branches, staff seats, storage, AI and WhatsApp (403 `PLAN_LIMIT_REACHED`);
  - **bookings never stop**;
  - warnings at 80% and 100%, once per meter and month;
  - a zero allowance means "not in the plan", never a warning email.
- **Suspended:**
  - dashboard writes → 423 `SALON_READ_ONLY`, except billing, sign-out, language and ending support;
  - staff API writes → 423;
  - customer new bookings and queue → 403 `SALON_SUSPENDED`;
  - everything stays readable.
- **Support access:**
  - one-time link (5 minutes, hashed, salon-bound);
  - one-hour session;
  - every change carries `impersonator_id`;
  - request, start and end are audited;
  - the owners are notified and see the session.
- **Tenancy:**
  - billing tables are platform data with an explicit `salon_id`, never taken from the client;
  - salon routes read only the current salon's rows (another salon's invoice → 404).

## 3. Files created
| Area | Files |
|---|---|
| Migrations | `2026_12_10_000100_create_billing_and_platform_tables`, `2026_12_10_000200_create_api_usage_table` |
| Billing models | `app/Modules/Billing/Models/` — SubscriptionPlan, PlanFeature, Addon, Coupon, SalonSubscription, SubscriptionAddon, PlatformInvoice, PlatformPayment, BillingCredit, UsageAlert, Impersonation, SupportNote |
| Actions | `Subscriptions`, `Invoicing`, `PlatformPayments`, `RunBilling`, `CheckUsage`, `SupportAccess` |
| Support | `Proration`, `Entitlements` (implements `PlanLimits`), `FeatureSync`, `PlatformMetrics`, `PlatformSettings`, `InvoiceNumbers`, `InvoiceDocument`, `BillingPresenter` |
| HTTP | `Http/Controllers/Web/{BillingController, SupportAccessController}`, `Http/Controllers/Admin/{AdminSalonController, AdminCatalogController, AdminSystemController}`, `Http/Middleware/ExpireSupportSession`, `routes/{web,admin}.php`, `BillingServiceProvider` |
| Core | `Contracts/PlanLimits`, `Providers/UnlimitedPlanLimits`, `Http/Middleware/{EnsureSalonWritable, CountApiRequest}`, `Payment/Events/GatewayWebhookUnmatched` |
| Views & lang | `resources/views/billing/invoice.blade.php`, `lang/{en,ar}/billing.php` |
| Dashboard | `Pages/Settings/{Billing, SupportAccess}.vue`, `Components/Billing/{AccountBanner, UsageMeters, InvoiceActionModal, types}` |
| Console | `Layouts/PlatformLayout.vue`, `Pages/Platform/{Overview, Salons/Index, Salons/Show, Subscriptions, Invoices, Plans, Coupons, Settings, AuditLog, Health}.vue` |
| Seeder | `database/seeders/BillingCatalogSeeder.php` |
| Tests | `tests/Unit/ProrationTest.php`, `tests/Feature/Billing/{SubscriptionLifecycleTest, EntitlementsAndSuspensionTest, ConsoleAndImpersonationTest}.php` |
| Docs | `adr/019-billing-and-super-admin.md`, this report, screenshots in `phase-14/` |

## 4. Files modified
- **Middleware and bootstrap:**
  - `bootstrap/app.php`, `bootstrap/providers.php`, `routes/web.php`, `routes/console.php`;
  - `ResolveSalonFromToken`: suspended salons can read; writes get 423;
  - `EnsureTwoFactorEnrolled`: support sessions skip the owner's 2FA prompt;
  - `HandleInertiaRequests`: shares `account` for the banners.
- **Errors:** `ErrorCode` + `lang/{en,ar}/errors.php` (10 codes).
- **Menu:** Billing and Support access items; Phase 14 marked shipped.
- **Hard stops:** `SaveBranch`, `InviteStaff`, `DiskStorageService`, `StudioLimits`, `NotificationRouter` (reason `plan_limit`).
- **WhatsApp meter:** `WhatsAppChannel` records `whatsapp_message`.
- **Payment webhook:** `ProcessGatewayWebhook` raises `GatewayWebhookUnmatched`, which Billing claims.
- **Notifications:**
  - `NotificationCatalog` + `lang/*/notifications.php`: 11 `billing.*` events and `security.support_access`;
  - `NotificationService`: salon-level events go to owners;
  - `SendNotification`: takes the salon from its log row, so jobs pushed outside a tenant still deliver. This also fixes the same latent issue for any console-dispatched notification.
- **Customer visibility:** `CreateBooking`, `ManageQueue` (no new bookings while suspended); customer salon lookups (suspended visible, closed hidden); `PublicSalonController`, `SalonSummary` (`accepting_bookings`).
- **Flutter:**
  - sb_api `HomeSalon.acceptingBookings`;
  - sb_core error codes;
  - sb_ui messages (AR/EN);
  - customer Home unavailable card.
- **Tests updated to the new rules:** `StaffApiAuthTest`, `PublicApiTest`, `PublicCatalogApiTest`, `DashboardAuthTest`, `PlatformAuthTest`, `TenantModelsArchitectureTest`.
- **Removed:** the Phase 1 placeholder `PlatformHomeController` and `Platform/Home.vue`.

## 5. Migrations
- `create_billing_and_platform_tables`: subscription_plans, plan_features, addons, coupons, salon_subscriptions (+ `limit_overrides`), subscription_addons, coupon_redemptions, platform_invoices, platform_payments, billing_credits, usage_alerts, impersonations, support_notes, platform_settings.
- `create_api_usage_table`: `api_usage_daily`.

Both are additive; no existing table changed shape. ERD §21.

## 6. Endpoints
See `api-map.md` → Phase 14:
- 15 salon routes (including the support-access link) and 28 console routes;
- `accepting_bookings` on the customer salon payloads;
- commands `billing:run` (daily 03:10 UTC) and `billing:usage-check` (hourly).

## 7. Screens
Screenshots in `docs/phases/phase-14/`:
1. `01` billing (EN)
2. `02` change plan with proration preview
3. `03` billing (AR, RTL)
4. `04` console overview
5. `05` salons
6. `06` salon detail
7. `07` support access with reason
8. `08` plans & add-ons
9. `09` provider health
10. `10` overview (AR)
11. `11` suspended banner

**States:**
- **Loading:** buttons show a spinner; the preview shows "Calculating…".
- **Empty:** no invoices, no salons, no coupons, no support sessions, no audit entries.
- **Error:** translated toasts, never raw exceptions.
- **Validation:** reason length; coupon rules.
- **No permission:**
  - an accountant sees billing read-only;
  - a receptionist gets 403;
  - the console needs the platform guard and 2FA.
- **Success:** toasts.

**Bugs the screenshots caught and I fixed:**
- the preview URL was missing its `?`;
- a zero allowance looked like "Limit reached" (and would have emailed owners monthly);
- "until next month" was shown for branches and seats;
- the Arabic meter line was forced LTR and read backwards.

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **482 tests, all passing** (23 new: 5 proration unit tests, 18 billing feature tests) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (133 files, 1,957 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **173 Flutter tests passing** (1 new); **both APKs build** |

**The tests the prompt asked for:**
- **Proration maths:**
  - halfway upgrade (+299.50 − 149.50 = 150.00);
  - downgrade into credit (−100.00);
  - half-up integer rounding (thirds, halves);
  - a 31-day month;
  - first and last day;
  - 31 same-price changes netting to exactly zero;
  - period switch (monthly → yearly) crediting 399.33 of unused time;
  - credit consumed by the next renewal.
- **Feature gating per plan:**
  - Starter, Professional and Enterprise each grant exactly their features;
  - the AI allowance reaches the `ai_studio` row;
  - an add-on brings its feature to a lower plan;
  - an override survives a recompute;
  - a plan edit in the console re-computes subscribers.
- **Limits:**
  - adding a branch, inviting a sixth seat and storing a file past 5 GB are refused (`PLAN_LIMIT_REACHED`);
  - WhatsApp is blocked on Starter;
  - an add-on lifts the WhatsApp limit to exactly 2,000;
  - **a booking past the monthly limit still succeeds**;
  - 80% and 100% alerts are sent once;
  - a zero allowance never warns.
- **Suspension behaviour:**
  - dunning walks past_due → reminders on days 1/3/7 (once each) → grace → suspended;
  - payment via a signed gateway webhook restores the subscription and the salon;
  - dashboard writes get 423 while GETs, the billing page and paying still work;
  - staff reads work and writes get 423;
  - the customer sees `accepting_bookings: false`, a new booking gets 403 `SALON_SUSPENDED`, and history stays.
- **Impersonation audit:**
  - a short reason is refused;
  - the request is audited with the admin as actor;
  - the link signs in as the owner without the owner's 2FA;
  - the banner shows the admin;
  - a change made in the session carries `impersonator_id` = the admin;
  - the owner is notified and sees the session with its reason;
  - ending closes the row and signs out;
  - the link can't be reused;
  - a wrong-salon link, an expired link and a session past one hour are all refused or ended (`why: expired`).
- **Also covered:**
  - coupons: once, repeating (2 months then full price), plan-restricted, max redemptions, once per salon;
  - invoice immutability and void;
  - bank transfer and manual suspension with the reason audited;
  - overview MRR/ARR from real data;
  - console pages all load; the console requires a platform session;
  - billing isolation (salon A can't see or pay salon B's invoice → 404);
  - accountant read-only; receptionist 403.

## 9. Decisions and defaults (ADR-019)
- **Catalog:**
  - prices per period;
  - running subscriptions keep their price until they change plan;
  - coupons don't discount proration charges.
- **Trials:** the first plan starts as a 14-day trial that converts by itself into the first invoice.
- **Plan changes:** apply at once, prorated by day. A billing-period change restarts the period; a downgrade the salon doesn't fit is refused.
- **Suspended salons:**
  - read-only, with features kept so history stays readable;
  - no new AI or WhatsApp costs;
  - a cancelled subscription grants nothing and is read-only too.
- **Console access:** every platform admin has the full console (no console roles yet).
- **API usage:** counted per salon and day with one upsert per request.

## 10. Known limits and follow-ups
- **Payment collection:**
  - no card-on-file auto-charge (needs a recurring gateway);
  - no refunds of platform payments from the console (a double payment stays on record).
- **Not built yet:**
  - self-service salon sign-up and onboarding;
  - invoice emails with the PDF attached (the email links to Settings → Billing).
- **Only QAR is exercised;** other plan currencies are supported by the schema but untested.
- **API usage** counts staff-API requests per salon; customer-app requests count under "platform" (0) because they are not bound to one salon.
- **The staff app** shows server messages for read-only writes but has no dedicated suspended banner yet.
