# ADR-019 — Billing, entitlements and the Super Admin console

Status: Accepted (2026-11-29) · Phase 14 · Defaults below are platform settings or catalog data, editable in the console without a release.

## Context
Phase 14 sells Smart Barber to salons: plans, add-ons, trials, invoices and collection. It also has to turn the plan into what a salon can do (features and limits), stop a salon that does not pay without ever stopping a booking mid-day, and give the platform team a console with support access that the salon can see. This is money (rule 3), ledgers (rule 4) and tenancy (rule 2) at once.

## Decisions

### 1. Catalog
- **Plans** (`subscription_plans`) have:
  - a price per billing period: 1, 3, 6 or 12 months, stored as the total for the period in minor units;
  - limits: branches, staff seats, bookings a month, AI generations a month, WhatsApp messages a month, storage in GB (`null` = unlimited);
  - trial days, public/active flags, and the features they include (`plan_features`, with per-feature limits such as the assistant's questions a month).
- **Add-ons** (`addons`) unlock one feature and may add allowance on top of a limited plan limit (AI Studio +300 generations, WhatsApp +2,000 messages). The six add-ons are AI Studio, WhatsApp, Marketing, Advanced POS, Memberships and the AI Assistant.
- **Seeded catalog.** Starter, Professional and Enterprise plus the six add-ons, seeded once by `BillingCatalogSeeder`, never overwritten.
  - **The prices are placeholders** (QAR 299 / 599 / 1,299 a month; 5% / 10% / 17% off for 3 / 6 / 12 months). The Super Admin sets the real prices.
- **Grandfathering.** A subscription keeps the price it was sold at (`price_amount` snapshot, also on each add-on) until it changes plan. A price edit affects new sales and plan changes only.
- **Feature and limit edits** to a plan re-compute every salon on it immediately.

### 2. Subscription lifecycle
`trialing → active → past_due → grace → suspended`, back to `active` on payment; `cancelled` at the period end when asked.
- **Trial.** A salon's first plan starts as a trial (14 days by default). The trial grants the plan's features. At its end the trial converts by itself: the first paid period starts and its invoice is issued. The owner can also start paying early.
- **Renewal.** At the period end the next period starts and its invoice is issued (`billing:run`, daily). It is idempotent: the row is locked and the period end moves forward, so a second run does nothing. A long-unbilled subscription catches up one period at a time.
- **Cancel.** `cancel_at_period_end`: everything works until the period end, then the subscription is `cancelled` and the salon becomes read-only (§5). Cancelling can be withdrawn until then.
- **One subscription row per salon at a time.** Subscribing again after a cancellation creates a new row. Salons with **no row at all** (existing salons, local demo data) are *unbilled*: no limits apply and their features stay as set by hand.

### 3. Proration — whole days, integers
`Proration::change(old, new, periodStart, periodEnd, at)`:
- `D` = whole UTC days in the period; `R` = days left (from `at`'s date).
- unused = round(old × R / D); charge = round(new × R / D); net = charge − unused.
- **Rounding** is half-up on the exact integer ratio (`intdiv(a·p·2 + w, w·2)`), never floats. Unit-tested on 30- and 31-day months, the first and last day, thirds, and a full period of same-price changes netting to zero.
- **Same billing period:** the period end is kept. A positive net is invoiced now (lines: "+ new plan, R of D days", "− unused old plan"); a negative net becomes **account credit** (`billing_credits`), used first on the next invoice.
- **Different billing period** (e.g. monthly → yearly): a new period starts today. The unused part of the whole recurring amount (plan + add-ons) is credited and the new period is charged in full.
- **Upgrades and downgrades both apply at once.** A downgrade the salon no longer fits in (more active branches or staff seats than the new plan allows) is refused with 409 `BILLING_PLAN_LIMIT_EXCEEDED` and the limits named. The preview shows this before the owner confirms.
- **Add-ons.** Adding one mid-period charges its remaining days; removing one credits them. Both are free during a trial.
- **Changes only from trialing or active.** A salon that owes money settles first.

### 4. Coupons, invoices, credit and payment
- **Coupons:**
  - percent (basis points) or fixed (minor units, one currency);
  - for the first invoice, a number of months, or forever;
  - an optional maximum number of salons, plan restriction and expiry date;
  - once per salon.
  - Coupons apply to subscription and renewal invoices only, not to proration charges.
  - Issued coupons can only be switched on or off: their terms are what salons accepted.
- **Platform invoices:**
  - **Numbering:** gapless `SB-YYYY-NNNNNN` for the whole platform, from a counter row locked for the transaction.
  - **Totals, in this order:** lines → coupon discount → tax (`billing.tax_rate_bp`, 0 by default; Qatar has no VAT today) → account credit.
  - **Zero total:** an invoice that nets to zero is paid at once.
  - **Immutable once issued:** a model guard allows only status, payment and reminder fields to change; deleting throws. A mistake is voided (with a reason), and any credit it used goes back to the salon as a new ledger row.
  - **Document:** a bilingual PDF.
- **Credit** is an append-only ledger (`billing_credits`: + proration, + manual grant, − applied, + void). The balance is the sum.
- **Payment:**
  - **Gateway checkout link.** The salon's own gateway (`PaymentGateway`) creates a hosted checkout link, settled only by its signed webhook. Like ADR-011, creating the link is the one gateway call made in the request, because the owner needs it now.
  - **Webhook routing.** `ProcessGatewayWebhook` raises `GatewayWebhookUnmatched` for a reference that is not a salon payment; Billing claims it. The Payment module never depends on Billing.
  - **Checks.** Amount and currency must match.
  - **Paying twice** (e.g. a transfer and a card) keeps both payments on record for a refund. It never double-applies.
  - **Bank transfers.** The Super Admin can record a bank transfer, with a reference, instead.

### 5. Dunning and suspension
- **Daily `billing:run`** (03:10 UTC; safe to repeat):
  - trial ending in 3 days → one reminder;
  - periods ended → renew, convert or cancel;
  - an open invoice past its due date (7 days to pay by default):
    - **past due:** immediately, with reminder emails on days 1, 3 and 7 after the due date (one each, counted on the invoice);
    - **grace:** after `billing.grace_days` (7);
    - **suspended:** after `billing.suspend_after_grace_days` (7) more.
  - **Payment** at any point makes the subscription active again and the salon active. A salon suspended across its period end starts a new period on payment.
- **Owner notifications.** Every step notifies the owners in-app and by email: invoice issued, payment received or failed, overdue, grace, suspended, reactivated, cancelled, trial ending, usage warning or limit reached. Recipients are whoever holds `billing.manage`. The emails run on the notification hub (ADR-016), queued.
- **Suspended means read-only, one flag: `salons.status = suspended`.**
  - **Dashboard:**
    - Every non-GET request is refused with 423 `SALON_READ_ONLY` (`EnsureSalonWritable`).
    - **Except:** billing and paying, signing out, language, and ending a support session.
    - A banner explains why and links to billing.
  - **Staff app:** reads work, writes get 423.
  - **Customer app:**
    - The salon stays visible (history, loyalty, receipts) with `accepting_bookings: false`.
    - The app shows "temporarily unavailable" and hides new-booking entry points.
    - `CreateBooking` and joining the queue refuse with 403 `SALON_SUSPENDED`; existing bookings can still be viewed, rescheduled or cancelled.
  - **Directory:** discovery lists active salons only.
  - **Features** stay on while suspended so history remains readable. A cancelled subscription grants none.
  - **Super Admin** can suspend or reactivate by hand, with a reason (logged).
  - **Changed earlier rule:** Phases 2–3 hid suspended salons completely. Phase 14 changes this as the prompt asks, and the old tests were updated.

### 6. Entitlements — features and limits
- **`salon_features` is computed** (`FeatureSync`) = plan features ∪ active add-ons. Rows carry `source = plan | addon`. Super Admin overrides (`source = override`, on or off) always win and survive a recompute.
  - `Feature::enabled()` is unchanged, so no module changed how it asks.
  - **Hand-set rows.** The first sync of a salon that gets a subscription replaces the hand-set (`manual`) rows.
- **Limits** = plan + active add-ons' extra allowance, then the Super Admin's per-salon overrides (a number, unlimited, or follow the plan).
- **Usage** is read from ledgers and live counts, never from a stored counter:
  - branches: active branches;
  - staff seats: active and invited members plus pending invitations;
  - AI generations and WhatsApp messages: this month's `usage_records`, with a new `whatsapp_message` meter recorded on each send;
  - storage: the sum of `media.size_bytes`;
  - bookings: this month's bookings.
- **Hard stop at 100%** through `Core\Contracts\PlanLimits` (Billing implements it; the default allows everything), so lower modules never import Billing:
  - **adding a branch:** `SaveBranch`;
  - **inviting staff:** `InviteStaff`;
  - **storing a file:** `DiskStorageService`, checked before the write;
  - **AI generations:** `StudioLimits`; the plan's allowance is also written onto the `ai_studio` feature row it already read;
  - **WhatsApp:** the router suppresses with reason `plan_limit`.
  - The error is 403 `PLAN_LIMIT_REACHED`.
  - A suspended or cancelled salon runs up no AI or WhatsApp costs.
- **Bookings never stop.** The monthly bookings limit only warns, even at 0. Never blocking a salon mid-day is stronger than the plan.
- **Warnings.** Hourly `billing:usage-check` tells the owners once per meter and month at 80% and again at 100% (`usage_alerts`, unique per salon, meter, month and level).

### 7. Super Admin console and support access
- **Access.** Admin subdomain, `platform` guard, two-factor mandatory (already from Phase 1). Every platform admin has full console access; console roles can come later.
- **Pages:** Overview, Salons (search, detail), Subscriptions, Invoices, Plans and add-ons, Coupons, global Audit log, Provider health, System settings.
- **Overview numbers are queries only** (rule 10; `PlatformMetrics`):
  - salons: total, active, suspended, new this month;
  - **MRR** = Σ live paid subscriptions' (plan + add-ons) ÷ period months, per currency; **ARR** = 12 × MRR;
  - **churn (30 days)** = subscriptions ended or suspended in the window ÷ paid subscriptions at its start;
  - **trial conversion (90 days)** = trials ended in the window with a paid invoice ÷ trials ended;
  - bookings, salon payments volume, platform revenue and unpaid invoices;
  - AI generations, assistant questions and WhatsApp messages (30 days), storage;
  - **API requests:** one upsert per request into `api_usage_daily`, per salon and UTC day (staff API by salon; other requests count under 0).
- **Provider health** shows what each provider is set to (configured, test provider, key missing, down) and the last 24 hours: webhooks and their errors, messages sent and failed per channel, AI generations, assistant questions, failed jobs, Redis.
- **Support access (impersonation):**
  - **Request.** A reason of at least 10 characters → a one-time link, stored hashed, valid for 5 minutes, for that salon only.
  - **Sign-in.** The link signs the admin in to the salon's subdomain as its owner, for at most an hour. There is no owner 2FA prompt: the admin passed 2FA on the console.
  - **Banner.** A banner names the admin and the reason, with "End support session".
  - **Audit trail.**
    - The request, the start and the end (button, expiry or sign-out) are audit events.
    - Every audit row written in the session carries `impersonator_id`.
    - The owners are notified (`security.support_access`, in-app and email).
    - Settings → Support access lists every session with the admin, the reason and the times.
  - **Invalid links.** A wrong-salon, expired or reused link is refused (`IMPERSONATION_INVALID`).
- **Support notes** are visible to the platform team only.

## Consequences
- \+ Prices, limits, dunning days and tax are data; nothing needs a release to change commercial terms.
- \+ Money stays integer and immutable: invoices are frozen, credit is a ledger, proration is exact and explainable on the invoice.
- \+ Limits never block a booking, and a suspended salon keeps every record readable.
- − No card-on-file auto-charge: the gateway contract has hosted checkout only, so renewals are invoices the owner pays by link or transfer. Auto-charge can come with a recurring gateway.
- − Coupons don't discount proration charges.
- − One subscription currency (QAR) is assumed by the seeded catalog; multi-currency plans are possible per plan but untested beyond QAR.
- − No self-service sign-up: salons are created as before (seeder, demo command). The console subscribes them and the owner picks a plan.
