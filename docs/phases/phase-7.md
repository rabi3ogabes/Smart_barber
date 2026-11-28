# Phase 7 — Loyalty and memberships — Report

Status: **DONE**. Both modules are gated by `salon_features`. Every benefit is an append-only ledger row, earned or spent only by the server. Every quality gate passes (section 8).

**Items for you:**
- **Defaults I chose:** see section 9; each is recorded in ADR-012 and is easy to change.
- **Saved-card renewals:** they need card tokenisation in the payment gateway (Q11). Until then, renewals are taken at the POS; the job and the recurring-charge path are built and tested with the fake gateway.
- **Phases 4–7 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Owners and general managers: Loyalty** (`/loyalty`)
- **Program builder:**
  - **Punch card:** visits for a reward, which services count, a minimum spend per visit, the reward (a free service, a free add-on, or % off) and how long it stays valid.
  - **Points:** points per currency unit, the value of a point, the minimum to redeem, and expiry.
  - **For both:** start and end dates, branches, and active / paused.
  - **Rules lock:** once a program has activity, its rules lock (the form says so); name, dates, branches and active can still change.
- **At a glance:** members, points outstanding, rewards ready, and redemptions in the last 30 days, all counted from the database.
- **Members:** search by name or phone, with each member's balance or "4 / 5" and a "Reward ready" badge.
  - **Member drawer:** balance, its value, ready rewards and the ledger history.
  - **Adjust:** + or − with a reason (`loyalty.adjust`; recorded with the person who made it).

**Managers: Memberships** (`/memberships`)
- **Plan builder:**
  - **Price and period:** monthly, quarterly or yearly.
  - **Included services:** a number of uses per term, or unlimited with a fair-use cap.
  - **Benefits and limits:** % off everything else, max uses per day, pauses per term, the longest pause, branches, and on sale or not.
  - **Price changes** apply to new sales only.
- **At a glance:** active, paused, renewing in 7 days, and monthly value (from members' price snapshots).
- **Members table:** tabs for current, renewing soon, paused, cancelled and expired, plus search.
- **Member detail:**
  - the term, uses today, and this term's uses per service (progress bars);
  - pause for N days, resume, cancel now or at the end of the term (`membership.pause_cancel`);
  - **Renew at the POS**;
  - the usage timeline (given-back uses struck through) and billing (purchase or renewal: paid, due or failed).
- **Sell a membership:** choose the plan and the customer. This opens a POS sale with the membership on it; it starts when that sale is paid.

**Reception: the POS** (a "Loyalty and membership" panel under the customer)
- The customer's card ("0 / 5" and "Reward ready" → **Use reward**) and points (**Use**, with the minimum shown).
- Their membership with this term's usage → **Apply membership**.
- **Sell a membership** (plans they don't already hold).
- **Discount labels:** perk discounts show as "Loyalty points", "Loyalty reward", "Included in membership" and "Member discount". Removing one gives the points, reward or use back.
- **Limits explained:** if a limit kept a haircut from being free, a toast says which (daily limit or term quota), and the extras discount still applies.
- **Booking checkouts** apply the membership or reward the booking's quote showed.

**Customers: the app** (Home → **My rewards**)
- **Punch card:** a progress ring ("4 / 5"), "1 more visit to your reward", and a **Reward ready** badge with "ask at the till".
- **Points:** the balance and its value.
- **History:** earned, used, expired and refunded rows.
- **Memberships:** status, renewal or end date, and "1 of 2 used" bars.
- **States:** loading, error with retry (never a raw exception), empty, and pull to refresh. AR (RTL) and EN.

**Booking quotes** (app and dashboard) show the membership cover and a ready reward before booking.

## 2. Rules, as enforced (ADR-012)

| Rule | Where |
|---|---|
| Loyalty ledger and usage ledger are append-only; balances are caches written with the ledger row, under a row lock | `Ledger`, `LoyaltyTransaction` / `MembershipUsage` model hooks |
| Never earned, spent or reversed twice for one source (unique source key; `reverses_id` unique) | migration indexes, `Ledger::exists` |
| Earning only on paid, completed sales, from the server's line totals, after commit | `EarnForOrder` via `PaymentSucceeded` + `PosOrderCompleted` |
| Refund → proportional reversal; an unused reward completed by the refunded visit is voided | `ReverseForRefund` |
| Redemption: order + account / reward locked; Idempotency-Key required | `RedeemAtPos`, routes |
| One active membership per plan per customer (database-enforced) | `customer_memberships.active_key` unique |
| Membership usage checked and recorded inside the POS transaction, with locking reads | `ApplyMembership`, `Terms` |
| Membership sale or renewal fulfilled inside the checkout transaction; a refusal rolls back the payment | `PosOrderCompleting` → `FulfilMembershipSale` |
| A term is billed at most once | `membership_charges` unique (membership, term start) |
| Pause limits: per term, max days; nothing usable while paused | `ManageMembership`, `Terms::usable` |
| Both modules are feature-gated (routes, listeners, adjusters) | `feature:` middleware, `LoyaltyPrograms::enabled`, `Memberships::enabled` |

## 3. Files created

| Area | Files |
|---|---|
| Migration | `2026_12_03_000100_create_loyalty_and_membership_tables` |
| Loyalty module (L6) | `Models/{LoyaltyProgram, LoyaltyAccount, LoyaltyTransaction, LoyaltyReward}`; `Support/{PunchCardRules, PointsRules, Ledger, LoyaltyPrograms, LoyaltySummary}`; `Actions/{EarnForOrder, ReverseForRefund, RedeemAtPos, ReleaseRedemption, AdjustBalance, ExpireLoyalty, SaveProgram}`; `Listeners/LoyaltyListeners`; `Events/LoyaltyRewardReady`; `Pricing/LoyaltyQuoteAdjuster`; controllers `PosLoyaltyController`, web `LoyaltyController`, API `CustomerLoyaltyController`; routes; `LoyaltyServiceProvider` |
| Membership module (L6) | `Models/{MembershipPlan, MembershipPlanService, CustomerMembership, MembershipUsage, MembershipCharge}`; `Support/{Terms, Memberships, MembershipSummary, ApplyResult}`; `Actions/{SavePlan, SellAtPos, FulfilMembershipSale, ApplyMembership, ReleaseUsage, ManageMembership, RunRenewals}`; `Jobs/ChargeRenewal`; `Listeners/MembershipListeners`; `Pricing/MembershipQuoteAdjuster`; controllers `PosMembershipController`, web `MembershipController`, API `CustomerMembershipController`; routes; `MembershipServiceProvider` |
| Payment / Core | `Core/Contracts/RecurringPaymentGateway`; `Payment/Actions/ChargeSavedMethod`; the fake gateway charges saved methods |
| POS hooks | `Events/{PosOrderCompleting, PosOrderOpened, PosDiscountRemoved, PosOrderVoided}` |
| Dashboard | `Pages/Loyalty/Index.vue`, `Pages/Memberships/Index.vue`, `Components/Pos/PerksPanel.vue` |
| Customer app | `sb_api`: `models/loyalty.dart`, `repositories/loyalty_repository.dart`; app: `features/loyalty/{loyalty_providers, loyalty_screen}.dart` (with `ProgressRing`) |
| Tests | `tests/Feature/Loyalty/{LoyaltyTest, PerksHttpTest}.php`, `tests/Feature/Membership/MembershipTest.php`, `tests/Concurrency/PerksRedemptionTest.php`, `tests/Support/{PerksFixture, redeem_once}.php`; Flutter rewards tests and goldens `rewards_{en,ar}.png` |
| Docs | `adr/012-loyalty-and-memberships.md`, this report and `phase-7/*.png` |

## 4. Files modified

- **POS:**
  - `ItemType::Membership` (taxed, never discounted; sold only through the Membership module).
  - `CompletePosOrder` dispatches `PosOrderCompleting`; `OpenOrder` dispatches `PosOrderOpened`.
  - `EditDraft` dispatches `PosDiscountRemoved` / `PosOrderVoided`; changing the customer removes their loyalty and membership discounts.
  - The order DTO exposes each discount's `source`.
- **`ErrorCode`:** 18 codes with AR/EN messages.
- **Routes, providers, schedule:**
  - Membership is registered before Loyalty.
  - `memberships:run` daily at 00:20 and `loyalty:expire` at 00:40, both idempotent per day.
  - `Menu`: Phase 7 shipped.
- **Dashboard:** POS page (perks panel, discount labels); `types.ts`.
- **Customer app:** Home's rewards card links to My rewards (was "coming soon"); route `/home/rewards`; 26 ARB strings (the two "coming soon" strings were removed).
- **`DemoSalonBuilder`:**
  - loyalty and membership features on;
  - a punch card (haircuts, free haircut) and a points program;
  - an adjustment from a paper card;
  - a "Gentleman monthly" plan sold at the POS.
  - The demo sales then earn, so one customer has a reward ready.
- **Tests:**
  - **Tenant-isolation dataset:** +9 models.
  - **Route × role matrix:** turns every feature on, since gating has its own tests.
- **Translations:** 175 dashboard keys in `lang/{ar,en}.json`.

## 5. Migrations

Follows erd §9 and §10. Additions to the ERD:
- **`loyalty_accounts`:** the cached balance per program and customer.
- **`loyalty_rewards`:** issued rewards with status.
- **`customer_memberships`:** `period_starts_on`, `home_branch_id` (where renewal drafts open), and the generated unique `active_key`.
- **`membership_charges`:** one row per billed term.

| Table | Purpose |
|---|---|
| `loyalty_programs` | type, name AR/EN, active, dates, rules JSON (validated by DTO), branches |
| `loyalty_accounts` | cached points and punches per program and customer |
| `loyalty_transactions` | the ledger: earn, redeem, expire, adjust, reverse; unique per source and type |
| `loyalty_rewards` | available → redeemed / expired / voided, with issuing and redeeming rows |
| `membership_plans`, `membership_plan_services` | price, period, extras discount, limits, branches; included services (quantity or unlimited + cap) |
| `customer_memberships` | status, term dates, renew date, pauses, price snapshot; one live per plan per customer |
| `membership_usages` | the usage ledger (use / reverse) |
| `membership_charges` | purchase and renewal charges per term (pending, paid, failed, waived) |

## 6. API endpoints

See `api-map.md` → Phase 7:
- **Staff POS:** 6 endpoints.
- **Customer:** 2 endpoints.
- **Dashboard:** 19 routes.

## 7. Screens

Dashboard screenshots were taken with Playwright against the seeded database, signed in as a general manager. There were no console errors, and the 390 px pages had no horizontal scroll.

| Screen | |
|---|---|
| Loyalty, Arabic: stats, programs, members | [01](phase-7/01-loyalty-ar.png) |
| Member drawer: balance, history, adjust | [02](phase-7/02-loyalty-member-ar.png) |
| Program builder (punch card) | [03](phase-7/03-loyalty-builder-ar.png) |
| Memberships: stats, plan, members | [04](phase-7/04-memberships-ar.png) |
| Membership detail: term usage, pause / cancel, renew, timeline, billing | [05](phase-7/05-membership-detail-ar.png) |
| Plan builder | [06](phase-7/06-plan-builder-ar.png) |
| POS perks panel: reward ready, points, sell a plan | [07](phase-7/07-pos-perks-ar.png) |
| Reward used: the haircut is free, labelled "Loyalty reward" | [08](phase-7/08-pos-reward-used-ar.png) |
| Membership applied at the POS (English) | [09](phase-7/09-pos-membership-en.png) |
| Loyalty and Memberships in English; Memberships on a phone | [10](phase-7/10-loyalty-en.png), [11](phase-7/11-memberships-en.png), [12](phase-7/12-memberships-mobile-en.png) |
| Customer app, My rewards (goldens) | [EN](../../apps/customer/test/goldens/rewards_en.png), [AR](../../apps/customer/test/goldens/rewards_ar.png) |

States:
- **Loading:** drawer skeletons, the POS panel skeleton, the app's loading view.
- **Empty:** no programs, no members, no plans, no usage yet, no history, "No rewards yet" in the app.
- **Error:** toasts with the server's message, retry in drawers, the POS panel and the app.
- **Validation:** rules, reasons, plan services, pause days, points to use.
- **No permission:** the builder and adjust show only with the permission (server-enforced; a barber gets 403); another salon's member is "not found".
- **Success:** toasts.

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **327 tests, 2,331 assertions, all passing** (49 new: 14 loyalty, 15 membership, 9 HTTP, 2 concurrency races, 9 isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (88 files, 1,060 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **89 Flutter tests passing** (5 new, including AR/EN goldens); **both APKs build** |

**The tests the prompt asked for:**
- **Punch-card counting, including refunds:**
  - 5 paid haircuts issue one reward and the card restarts at 0 (balance = ledger SUM).
  - **No punch:** for a non-eligible service, a visit below the minimum spend, or a free (reward) haircut.
  - **Refunds:** a refunded visit takes its punch back. Refunding the visit that completed a card voids the unused reward and restores 4 / 5.
  - **Rewards:** a used reward comes back when its line is refunded.
  - **Idempotent:** earning twice for one sale writes one row.
- **Points:**
  - earned per whole currency unit, and reversed in proportion to partial refunds (150 → 105 → 0);
  - redeemed as a fixed discount, and given back on discount removal and on void;
  - **Refused:** below the minimum, over the balance, and worth more than what's left to pay (rolled back).
- **Points expiry:** FIFO over two earning dates and a redemption (68 expire on day 31, the remaining 45 on day 41), once per day. Rewards expire past their date.
- **Concurrent redemption:** 6 OS processes spend the same 100 points, and race for the last membership use. Exactly one wins each time; the balance equals the ledger SUM. This test caught a real REPEATABLE READ snapshot bug in the membership count, now fixed with locking reads.
- **Membership usage limits:**
  - included haircut free, beard −10 %;
  - the second use the same day is not free (daily limit, still −10 %, and the till is told);
  - the next day it is free again; the third in the term hits the quota;
  - unlimited stops at its fair-use cap;
  - with nothing to apply, the limit is the error.
  - Uses come back on discount removal, void and refund — once each.
- **Renewal and pause edge cases:**
  - **Pause:** over the max days or a second pause in the term is refused; nothing is usable while paused; an early resume gives back the unused days; a pause that ends resumes automatically.
  - **Renewal:**
    - one pending charge when due (a re-run adds none);
    - expiry after the grace days fails the charge;
    - a POS renewal paid early keeps the old term's quota until the new term starts, then rolls over;
    - a saved card renews by payment, and a declined one fails the charge.
  - **Cancel:** at the end of the term (no renewal, then cancelled) or now (unusable at once).
  - **Selling:** two sales of the same plan racing to checkout — the second rolls back with no payment; a refunded membership sale ends it.

**Also covered:**
- **Feature gating:** pages and staff API return 403 while off; nothing is earned while off.
- **Permissions:**
  - a barber can't manage programs or plans;
  - a receptionist can't adjust or pause;
  - adjust needs a reason;
  - the route × role matrix covers the new pages.
- **Idempotent redemption:** no key → 428; the same key replays without spending twice.
- **Tenant isolation:** another salon's member, membership, program and POS order are 404; plus 9 new models in the isolation dataset.
- **Customer API:** your own card and memberships only; a stranger and a salon with loyalty off see nothing.
- **Booking quotes:** show the reward and the membership cover, and checkout applies them.
- **Flutter:**
  - My rewards opens from Home and shows the ring "4 / 5", "1 more visit", points and value, and the membership usage;
  - the reward-ready badge;
  - empty, and error → retry, never a raw exception;
  - goldens AR and EN.

## 9. Decisions and defaults (ADR-012)

- **Booking quotes are previews.** Nothing is reserved at booking (a no-show must not burn a member's use). Checkout applies the benefit for real; if a limit was reached in between, the customer pays the difference and the till explains why.
- **Over-limit included service:** it gets the extras discount rather than full price.
- **Refunding a membership sale ends the membership immediately.** You may prefer "until the end of the paid term".
- **Grace after a term ends:** 3 days to renew before it expires.
- **Rules lock after first use** (refunds recompute with them); a new deal is a new program.
- **Negative punches:** if a refunded visit had completed a reward that was already used, the shortfall is repaid by later visits; the card never shows below 0.
- **One reward per sale; one points redemption per sale.**

## 10. Known limits and follow-ups

- **Stale drafts:** a draft left open keeps the points or uses it reserved until voided. A "void stale drafts" job is proposed for a later phase.
- **Saved-card renewals need card tokenisation in the real gateway (Q11).** Today renewals are taken at the POS; the path is tested with the fake gateway.
- **Notifications** ("reward ready", "points expiring", "membership renewing") arrive with Phase 11; the events are in place.
- **Staff app:** its POS screens are Phase 8 and will use the staff endpoints above.
