# ADR-018 — Inventory ledger and commissions

Status: Accepted (2026-11-29) · Phase 13 · The defaults below are settings or rule data, so a salon can change them without a release.

## Context
Phase 13 tracks every product movement and turns sales into a payroll-ready commission statement. Both are money-adjacent ledgers (rule 4). Stock must never drift from its history; a commission must never change once payroll has used it; and refunds must undo exactly what the sale earned.

## Decisions

### 1. Stock is the sum of an append-only ledger
- **Movements.** `inventory_movements` holds one row per change, per branch and product, with a signed quantity, the unit cost at the time, the source (order line, purchase order, stocktake), the actor and a reason. Types: purchase, sale, service_use, adjustment, transfer_out, transfer_in, return, stocktake.
- **Append-only.** Rows can't be updated or deleted (model guard); corrections are new movements.
- **`branch_stock.on_hand` is a cache.** It is written only by `StockLedger::move`, which locks the row, appends the movement and moves the cache by the same amount in one transaction. Tests assert cache = SUM(ledger) after every kind of movement.
- **Going below zero.** Only sales and use in a service may take stock below zero: the product physically left, and refusing a real sale helps nobody. The UI flags "below zero", and the next count fixes it. Adjustments and transfers refuse with 409 `STOCK_INSUFFICIENT`.
- **Sales and refunds.** The POS writes `sale` (−) inside the checkout transaction and `return` (+) inside the refund transaction, through `PosStock`. POS (L5) calls down to Inventory (L4), so Inventory never listens to POS.
- **Transfers.** Both sides commit in one transaction and share a `transfer_group`. The two stock rows are locked in branch-id order, so opposite transfers can't deadlock. A test injects a failure after the "out" row and checks that nothing was written.
- **Use in a service.** Professional products used on a client are recorded from the dashboard or the staff app (`inventory.adjust`); the staff app sends an Idempotency-Key.

### 2. Purchasing and counts
- **Purchase orders.**
  - **Status flow:** draft → ordered → partially_received → received; a draft or ordered PO can be cancelled.
  - **Numbering:** `PO-YYYY-NNNN`, gapless per salon and year.
  - **Receiving:** only what's outstanding can be received. Each received line writes a `purchase` movement at the PO's unit cost and sets the product's cost to the latest received cost. *Default — last cost, not weighted average.*
  - **Suppliers:** a name and contact details.
- **Stocktakes.**
  - **Start:** snapshots the ledger's quantity for every active product (expected). One open count per branch (409 `STOCKTAKE_OPEN`).
  - **Count:** staff enter what's on the shelf, and can save and come back.
  - **Complete:** posts a `stocktake` movement for each counted line whose count differs (counted − expected). Uncounted lines change nothing.
  - **During the count:** sales stay in the ledger; the count describes the shelf when it began.
  - **Variance report:** units and value at cost, per product and in total.
- **Low stock.** Each branch sets a threshold per product. Falling to it sends one `inventory.low_stock` alert (in-app and email) to people who manage or adjust stock in that branch. It alerts again only after stock went back above the threshold.

### 3. Barcodes
- **Lookup.** `products.barcode` (or the SKU) is looked up by `/products/lookup` (dashboard POS and inventory) and `/staff/products/lookup` (staff app). It is allowed with `inventory.view` or `pos.access`; stock is included only with `inventory.view` in that branch.
- **Dashboard.** Scanners act as keyboards: the POS and inventory search boxes treat Enter as a scan. An exact barcode or SKU match adds the product to the sale or jumps to its row.
- **Staff app.** Uses the camera (`mobile_scanner`) or a typed code. The iOS camera-usage text was added to both apps; the customer app's QR scanner had been missing it.

### 4. Commission rules and precedence
- **A rule has:**
  - **Who:** a barber, or everyone.
  - **Applies to:** services (including add-ons) or products.
  - **Target:** a specific service or product, a category, or everything.
  - **Amount:** percent (basis points of the line before tax, after discounts) or a fixed amount per unit.
  - **Optional monthly tiers** and **effective dates**.
- **Precedence — the most specific wins** (`RuleResolver`, tested level by level):
  1. this barber + this service/product
  2. this barber + its category
  3. this barber, everything of that kind
  4. everyone + this service/product
  5. everyone + its category
  6. everyone, everything (the salon default)
- **Ties.** Within a level, the rule that took effect most recently wins, then the newest.
- **Which rules count.** Only active rules in effect on the sale's local date. No matching rule means no commission for that line.
- **Add-ons** have no catalogue category, so they match only levels 3 and 6.
- **Tiers.** When the barber's month-to-date sales of that kind, including this line, reach a tier's `from_amount`, the whole line is paid at that tier's rate. *Default — step, not marginal; it is simple to explain on a statement.*
- **Tips** go to the barber at `commission.tips_share_bp` (default 100%).
- **Product lines** earn commission for the barber chosen on the line. The POS barber selector now also applies to products. Lines without a barber earn nothing.
- **What earns nothing.** Memberships and balance-due lines.
- **Feature gate.** Commissions are written only while the salon has the `commission` feature.
- **One source of rates.** The Phase 3 placeholder `barber_services.commission_rate_bp` is not read: nothing sets it, and a level-1 rule (this barber + this service) does the same job visibly.

### 5. The commission ledger
- **Rows.** `barber_commissions` is append-only:
  - an `earn` per line, written inside the checkout transaction (on `PosOrderCompleting`);
  - a `reverse` (negative) per refund, written inside the refund transaction (on the new `PosOrderRefunding`).
- **Reversals stay exact.** Each one takes the cumulative refunded share minus what was already reversed, so partial refunds always net to exactly the original. Tested with an amount that doesn't divide evenly.
- **Snapshot.** Each row keeps the rule, its calculation and rate as applied, the base and the amount. A later rule change never rewrites history.

### 6. Statements and the lock
- **What a statement holds.** A statement (barber, period of at most 62 days, no overlap) collects the barber's ledger lines whose local date is in the period and that no other statement holds.
- **Drafts.** A draft can be rebuilt, which picks up new sales and refunds in the period. Deductions (an amount and a reason) can be added and removed.
- **Approval locks it.** `commission.statement.approve` approves the statement, and approving locks it:
  - the statement, its lines' `statement_id` and its deductions can't be changed or deleted (model guards; 409 `COMMISSION_STATEMENT_LOCKED`);
  - it can't be rebuilt;
  - the ledger's own fields are never editable anyway.
- **After the lock.** A refund of a sale in a locked period is a new reversal in the period it happens, so it shows on the next statement.
- **Exports.**
  - **PDF:** bilingual statement, the same layout family as the invoices.
  - **Payroll CSV:** one row per approved statement whose period starts in the range, in major units, UTF-8 with a BOM.
- **Who sees what.**
  - Owners, general managers, branch managers (their branches' statements) and accountants see statements.
  - Barbers ("own") see only their own: in the dashboard and in the staff app (Me → My commissions), with this month's running total.
  - Rules are managed by the owner and the accountant (`commission.rules.manage`).

## Consequences
- \+ Stock can always be explained movement by movement, and a count shows exactly what was lost or found.
- \+ Payroll numbers are frozen once approved; refunds after approval never change a paid statement.
- \+ Rule precedence is predictable and visible on the rules page.
- − Products sold without a barber earn no commission. Reception must pick the barber on product lines when commissions apply.
- − Product cost is the last received cost, not a weighted average.
- − Stock is allowed below zero after sales; the inventory screen flags it until the next count.
