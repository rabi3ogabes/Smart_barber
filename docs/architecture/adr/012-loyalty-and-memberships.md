# ADR-012 — Loyalty and memberships

Status: Accepted (2026-11-28) · Phase 7 · The ledger rules are not reversible once real customers hold balances. The numbers that are only defaults (grace days, schedule times, what a refund does to a membership) are noted as such.

## Context
Phase 7 adds two paid-for modules, each gated by `salon_features`:
- **Loyalty:** punch cards ("buy 5, get 1 free") and points.
- **Memberships:** plans with included services, sold and renewed like any other sale.

Both touch money and customer trust, so they follow ADR-003: append-only ledgers, cached balances, server-side rules only.

## Decisions

### 1. Ledgers
- **Loyalty.** `loyalty_transactions` is append-only (model hooks refuse update and delete). Rows are `earn`, `redeem`, `expire`, `adjust` and `reverse`, with signed `points` and `punches`.
  - **One row per source and type:** a unique key on (program, source_type, source_id, type) means a replayed event or a double click can't earn, spend or reverse twice. Manual adjustments have no source id (NULLs never collide), so several may be posted.
  - **Balance = SUM of the ledger.** `loyalty_accounts` caches it. Only `Ledger::post` writes either, in the same transaction, after locking the account row `FOR UPDATE`.
- **Memberships.** `membership_usages` is append-only. A `use` is +1. A `reverse` is −1, linked by a unique `reverses_id`, so a use is given back at most once, whichever path asks (discount removed, draft voided, line refunded).
- **Charges.** `membership_charges` records what each term was billed. It is unique per (membership, term start), so a term is never billed twice.

### 2. Earning (server only, never the client)
- **When.** After commit, on `PaymentSucceeded` (for POS payables) and on `PosOrderCompleted`. Whichever arrives last for a completed sale earns; the unique source makes the other a no-op.
- **What counts.** The charged `line_total` of services, add-ons and products. Tips, balance-due lines and membership lines never earn. A line paid with points, a reward or a membership earned nothing for the part that was not paid.
- **Points.** `floor(charged × earn_per_unit / 10^scale)`, with expiry `expiry_days` after earning.
- **Punches.** One per charged unit of an eligible service, when the visit reaches `min_spend`.
  - Every `required_count` punches become a `loyalty_rewards` row (available → redeemed | expired | voided).
  - The punches it used are a `redeem` row sourced from that reward. `LoyaltyRewardReady` is emitted; the notification itself is Phase 11.
- **Rules lock after first use.** Once a program has ledger rows, its type and rules can't change (`LOYALTY_RULES_LOCKED`), because refunds recompute with them. Name, dates, branches and active can still change; a new deal is a new program.

### 3. Refunds
- **Earnings.** `ReverseForRefund` recomputes what the sale should have earned from the units still kept: points scale with the money kept, and punches count the kept eligible units (zero below the minimum spend). The difference from what was earned, net of earlier reversals, is ONE `reverse` row per credit note.
- **Punches short of a reward already issued.** The newest unused reward is voided and its punches given back. If the reward was already used, the shortfall stays as negative punches, repaid by later visits; the cards show `max(0, punches)`.
- **What the sale spent.** A wholly refunded sale returns the points it spent; a wholly refunded line returns a reward used on it.
- **Memberships.** A refunded covered line gives its use back. A refunded membership or renewal line cancels the membership immediately (the money went back). *Default — the owner may prefer "until the end of the paid term".*

### 4. Spending at the POS
- **Shape.** Loyalty and membership benefits are `pos_order_discounts` rows with `source = loyalty | membership` and a reference. The redeem or use row is written in the same draft transaction, so the draft shows exactly what checkout will charge.
- **Locks.** Order, then the loyalty account or reward row (`FOR UPDATE`).
  - Points need `min_redeem ≤ points ≤ balance`, and may not be worth more than what is left to pay (`LOYALTY_REDEEM_TOO_LARGE`, with the maximum).
  - Rewards: one per sale. A free service or add-on is a 100 % line discount on the matching line; a "% off" reward is an order discount.
- **Giving back.** Removing the discount, voiding the draft or changing the customer gives it back (the sync `PosDiscountRemoved` / `PosOrderVoided` events run in the edit transaction).
- **Approval.** Loyalty discounts need no manager approval; a later manual discount is still judged on the order's total discount.
- **Idempotency.** Every spend endpoint requires an Idempotency-Key (rule 6).
- **Proof.** `tests/Concurrency/PerksRedemptionTest.php` races 6 OS processes spending the same 100 points, and the last membership use. Exactly one wins, and the cached balance equals the ledger SUM.

### 5. Booking quotes
- **Preview.** `LoyaltyQuoteAdjuster` and `MembershipQuoteAdjuster` are tagged `PriceAdjuster`s. They show a ready reward or membership cover in the quote. `adjust()` is read-only and `commit()` is a no-op: nothing is reserved at booking time.
- **Order.** The Membership provider is registered first, so cover is applied before a reward and the customer keeps the reward for something else.
- **Checkout.** Opening the booking's sale (`PosOrderOpened`, after commit) applies the same benefits for real, best effort. If a limit was reached in between (another visit used the last haircut), the customer pays the difference and the till sees why. This is the honest option: reserving uses at booking time would let a no-show block a member's allowance.

### 6. Memberships
- **One live membership per plan per customer.** A generated `active_key` (customer-plan while active or paused) carries a unique index, so the database refuses a second one. The sale is also checked when the line is added and again, under lock, at checkout.
- **Selling through the POS.** A `membership` line (taxed, never discounted) priced by the Membership module: the plan's price for a sale, or the member's `price_snapshot` for a renewal.
  - The sync `PosOrderCompleting` event, inside the checkout transaction, starts the membership or pays its next term, with a paid charge row.
  - If that is refused, the whole checkout rolls back: the customer is never charged for something they didn't get.
- **Usage checks.** Applying a membership locks the order and every membership row `FOR UPDATE`. It then counts usage with locking reads.
  - Locking reads matter: under REPEATABLE READ, a plain read after waiting for the lock sees the snapshot from before the wait. The race test caught exactly this (all 6 tills got the last use) before the fix.
  - Limits: the per-term quantity, the fair-use cap for "unlimited", and `max_uses_per_day`. Days are the branch's local calendar days.
  - An included service over a limit gets the extras discount instead of being free, and the response names the limit (`MEMBERSHIP_DAILY_LIMIT` / `MEMBERSHIP_QUOTA_USED`). With nothing to apply at all, that code is the error.
- **Terms.** Local dates. A monthly term bought on 15 March runs 15 March – 14 April; `renew_at` is the day after.
  - **Early renewal:** paying before the term ends extends `ends_on`; the new term (and its quota and pauses) starts when the current one ends.
  - **Grace:** after `ends_on`, there are 3 days to renew before the membership expires and its pending charge fails. *Default.*
- **Pause.** Active memberships only, at most `max_pauses_per_term` times, 1 … `max_pause_days` days.
  - The term and renewal date move out by the paused days; resuming early gives the unused days back.
  - The daily run resumes ended pauses. Nothing is usable while paused.
- **Cancel.** Now (status cancelled at once) or at the end of the paid term (no renewal; cancelled by the daily run).
- **Renewal (daily `memberships:run`, 00:20).** A membership due creates ONE pending charge for the next term.
  - **Saved card:** with a saved method (`gateway_subscription_ref`) and a gateway implementing the new optional `RecurringPaymentGateway`, the queued `ChargeRenewal` job charges it. The payment's success (immediately, or by the signed webhook as in ADR-011) extends the term.
  - **Otherwise:** reception renews at the POS. The renewal line pays the pending charge.
  - **Gateway status:** the fake gateway implements recurring charges. Tap does not yet: card tokenisation is outside Phase 7, so real renewals are POS renewals until then.

### 7. Expiry (daily `loyalty:expire`, 00:40)
- **Points expire first-in, first-out.** The amount that has expired is the expired credits not yet consumed by any debit (redemptions, reversals, earlier expiries), capped at the balance.
- **One `expire` row per account per day** (source `expiry:YYYYMMDD`), so a second run the same day changes nothing.
- **Rewards** past their date become expired.

### 8. Gating and permissions
- **Feature gating.** Every loyalty and membership route sits behind `feature:loyalty` / `feature:membership` (403 `FEATURE_NOT_AVAILABLE`). Listeners and adjusters also check the feature, so a salon without the module earns and shows nothing.
- **Permissions** (permissions.md):
  - `loyalty.view`, `loyalty.manage` (programs) and `loyalty.adjust` (with a reason, recorded with the actor);
  - `membership.view`, `membership.manage` (plans), `membership.sell` and `membership.pause_cancel`;
  - spending at the till needs `pos.access` in the branch.

## Consequences
- \+ Every balance can be rebuilt from its ledger; every benefit is traceable to the sale, credit note or person that caused it.
- \+ Concurrency is proven, not assumed: the race test caught a real snapshot bug before it shipped.
- − A draft that is left open (never paid, never voided) keeps the points or uses it reserved until it is voided. An automatic "void stale drafts" job is a follow-up.
- − Booking quotes are previews: a member can be shown "free" and pay at checkout if their last use was spent in between. The till explains it.
- − Real saved-card renewals wait for card tokenisation in the gateway adapter (Q11).
