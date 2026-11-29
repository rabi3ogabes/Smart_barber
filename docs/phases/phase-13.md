# Phase 13 — Inventory and commissions — Report

Status: **DONE.** Every quality gate passes (section 8).

**Items for you:**
- **Defaults I chose** (ADR-018; all changeable):
  - stock may go below zero only after a sale or use in a service (flagged until the next count);
  - product cost = last received cost;
  - commission tiers pay the whole line at the tier reached;
  - tips go 100% to the barber (a setting);
  - statements are at most 62 days, and approving one locks it.
- **Product lines need a barber to earn commission.** The POS barber picker now also applies to products; product lines without a barber earn nothing. Say if products should earn for someone by default (e.g. the booking's barber).
- **`barber_services.commission_rate_bp` (a Phase 3 placeholder) is not used.** A level-1 rule (this barber + this service) does the same job visibly, so there is one source of rates.
- **I fixed a pre-existing iOS gap:** the customer app's QR scanner had no camera-usage text (iOS stops the app without it). Both apps now have one.
- **Local dev database was rebuilt.** A test command I ran fell back to `.env` and wiped the sandbox's dev database. I re-seeded it (`migrate:fresh --seed`) with the project's demo data. The test database, the repository and the live site were not affected.
- **Phases 4–13 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Inventory (dashboard → Inventory; plan feature `inventory`)**
- **Stock:** every product with on hand at the branch, a low-stock "alert at" threshold, value at cost, and "Low" / "Below zero" badges with a filter.
  - **Search or scan** a barcode (Enter jumps to the product).
  - **Adjust** with a reason (damaged, returned to supplier, found…).
  - **Used** for professional products used in a service.
  - **Transfer** to another branch.
  - **History** of every movement.
- **Purchase orders:**
  - **Create:** suppliers (name and contact) and drafts with products, quantities and unit costs.
  - **Order and receive:** mark as ordered, receive all or part of a delivery (stock goes up at the PO's cost), cancel.
  - **Statuses:** draft, ordered, partly received, received, cancelled.
- **Stock counts:**
  - **Count:** start a count (expected quantities are snapshotted), enter counts as you go, save and come back.
  - **Complete:** only the differences are posted.
  - **Variance report:** units and value at cost per product, the totals, and how many weren't counted.
- **Low-stock alerts:** when stock falls to the threshold, the people who manage or adjust stock in that branch get one in-app and email alert. It alerts again only after a refill.
- **Products** now have a cost and a use: for sale, professional use, or both.

**Point of sale**
- **Scan to add:** a barcode scanner adds the product straight to the sale (Enter in the search box). Unknown codes say so.
- **Sales and refunds** move stock in the same transaction as the sale or refund.
- **Products can carry a barber**, for product commissions.

**Commissions (dashboard → Commissions; plan feature `commission`)**
- **Rules** (owner and accountant):
  - for a barber or everyone;
  - on services or products;
  - for one service or product, a category, or everything;
  - a percent or a fixed amount per unit;
  - optional monthly tiers and effective dates.
- **The rules page** shows the six precedence levels and each rule's level. Set the barbers' share of tips there too.
- **Statements** (owner and accountant):
  - build one for a barber and period;
  - add or remove deductions with a reason;
  - **Approve and lock**;
  - download a bilingual **PDF**;
  - export the **payroll CSV** for a date range.
- **Who sees statements:** branch managers see statements for barbers in their branches; barbers see only their own.

**Barbers (staff app → Me)**
- **My commissions:** this month so far (services, products, tips), the list of statements, and each statement with its lines and deductions. Approved statements say they're locked.
- **Stock check** (with the inventory feature):
  - scan with the camera or type a code to see the product, price and stock at my branch;
  - staff allowed to adjust stock can record a professional product **used in a service** (retry-safe).

## 2. Rules, as enforced (ADR-018)

| Rule | Where |
|---|---|
| Stock = sum of an append-only ledger; the branch cache moves with each movement under a row lock; movements can't be edited or deleted | `StockLedger`, `InventoryMovement` guards |
| Only sales and use in a service may go below zero; everything else is refused (409) | `StockLedger::move` |
| POS sale (−) and refund return (+) are written inside the checkout / refund transaction | `PosStock`, `CompletePosOrder`, `RefundOrderItems` |
| Transfers: both sides or neither, locked in branch order, one `transfer_group` | `StockOperations::transfer` |
| PO flow draft → ordered → partially_received → received / cancelled; receive only what's outstanding; gapless PO numbers | `PurchaseOrders` |
| One open count per branch; completion posts variances only | `Stocktakes` |
| One low-stock alert per dip, to stock managers in that branch | `StockLedger`, `NotificationService` |
| Rule precedence: barber+item > barber+category > barber > item > category > default; then latest effective date | `RuleResolver` |
| Earn inside checkout; exact reversal inside each refund | `CommissionLedger`, `PosOrderRefunding` |
| Approved statements, their lines and deductions are immutable; later refunds land in the next period | `Statements`, model guards |
| Branch and own scopes; 404 outside scope | `InventoryScope`, `CommissionController`, `StaffCommissionController` |
| Tenant isolation | `BelongsToSalon` on 11 new models, all in the isolation dataset |

## 3. Files created

| Area | Files |
|---|---|
| Migration | `2026_12_09_000100_create_inventory_and_commission_tables` |
| Inventory (L4) | `Models/{Supplier, BranchStock, InventoryMovement, PurchaseOrder, PurchaseOrderItem, Stocktake, StocktakeLine}`; `Actions/{StockLedger, StockOperations, PurchaseOrders, Stocktakes}`; `Support/InventoryScope`; `Http/Controllers/Web/{InventoryController, PurchasingController}` |
| POS | `Support/PosStock`, `Events/PosOrderRefunding` |
| Commission (L6) | `Models/{CommissionRule, BarberCommission, CommissionStatement, CommissionDeduction}`; `Actions/{CommissionLedger, Statements}`; `Support/{RuleResolver, CommissionPresenter, StatementDocuments}`; `Http/Controllers/Web/CommissionController`, `Http/Controllers/Api/StaffCommissionController`; `routes/{web, api}.php`; `CommissionServiceProvider`; `resources/views/commissions/statement.blade.php` |
| Dashboard | `Components/Inventory/{InventoryTabs.vue, types.ts}`; `Pages/Inventory/{Index, PurchaseOrders, Stocktakes}.vue`; `Pages/Commissions/{Index, Rules}.vue` |
| sb_api | `models/inventory.dart`, `repositories/staff_inventory_repository.dart` |
| Staff app | `features/stock/stock_check_screen.dart` (with the camera scanner), `features/commissions/my_commissions_screen.dart` |
| Tests | `tests/Feature/Inventory/InventoryTest.php`, `tests/Feature/Commission/{CommissionTest, InventoryCommissionHttpTest}.php`; staff `test/stock_commissions_test.dart`; sb_api `StaffInventoryRepository` group |
| Docs | `adr/018-inventory-and-commissions.md`, this report, screenshots in `phase-13/` |

## 4. Files modified

- **Core:**
  - `ErrorCode`: 7 codes, with AR/EN messages.
  - `Menu`: phase 13 shipped (Inventory, Commissions).
- **Notification:**
  - catalog event `inventory.low_stock` with AR/EN wording;
  - recipients for it (stock managers in the branch).
- **POS:**
  - checkout and refund write stock movements;
  - refunds dispatch `PosOrderRefunding`;
  - `pos_order_item` added to the morph map;
  - the POS page scans barcodes and sets a barber on product lines.
- **Inventory:**
  - the product form gains cost and use;
  - new routes, and the barcode lookup.
- **Catalog:** the `BarberService` doc block records that `commission_rate_bp` is unused.
- **Dashboard:** 211 lang keys in each language.
- **Staff app:**
  - Me lists My commissions and Stock check (by feature and permission);
  - `mobile_scanner` added;
  - 36 ARB strings;
  - new goldens.
- **Both apps:** iOS `NSCameraUsageDescription`.
- **Tests:** isolation dataset +11 models.
- **Docs:** `erd.md` §17–18 as built, `modules.md` Inventory and Commission, `api-map.md` Phase 13.

## 5. Migrations

| Table | Purpose |
|---|---|
| `suppliers` | supplier and contact |
| `branch_stock` | on hand per branch and product (cache of the ledger), low-stock threshold, last alert |
| `inventory_movements` | the append-only stock ledger |
| `purchase_orders` · `purchase_order_items` | orders, lines, quantities ordered and received, unit cost |
| `stocktakes` · `stocktake_lines` | counts, expected snapshot, counted, variance |
| `commission_rules` | who, what, percent or fixed, tiers, effective dates |
| `barber_commissions` | the append-only commission ledger (earn and reverse) |
| `commission_statements` · `commission_deductions` | statements (draft → approved, locked) and their deductions |

## 6. Endpoints

See `api-map.md` → Phase 13:
- **Inventory:** 19 dashboard endpoints, including the barcode lookup.
- **Commissions:** 12 dashboard endpoints.
- **Staff app:** 4 endpoints (lookup, use in service, my commissions, a statement).

## 7. Screens

| Screen | |
|---|---|
| Inventory: stock | [EN](phase-13/01-inventory-en.png), [AR](phase-13/08-inventory-ar.png) |
| Purchase orders, and a PO being received | [list](phase-13/03-purchase-orders-en.png), [detail](phase-13/04-po-detail-en.png) |
| Stock count in progress | [EN](phase-13/05-stocktake-counting-en.png) |
| Commission rules | [EN](phase-13/06-commission-rules-en.png) |
| Statement drawer; commissions in Arabic | [EN](phase-13/07-statement-en.png), [AR](phase-13/09-commissions-ar.png) |
| Staff app: stock check, a statement (goldens) | [EN](../../apps/staff/test/goldens/stock_check_en.png), [AR](../../apps/staff/test/goldens/stock_check_ar.png), [statement AR](../../apps/staff/test/goldens/commission_statement_ar.png), [EN](../../apps/staff/test/goldens/commission_statement_en.png) |

States:
- **Loading:** skeletons for movements, PO detail, count lines and statements.
- **Empty:** no products, no purchase orders, no counts, no statements, no rules; "Scan a product" in the staff app.
- **Error:** toasts with the server's message; retry in the staff app (tested); "No product with that barcode."
- **Validation:** reason required for adjustments; quantities; PO lines; rule values (percent ≤ 100%); statement periods.
- **No permission:** actions hidden without the permission; 403 / 404 on the server (tested); no Stock check or My commissions in the staff app without the feature.
- **Success:** "Stock adjusted", "Delivery received; stock updated", "Count completed", "Statement approved and locked".

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **459 tests, 3,581 assertions, all passing** (12 new feature tests: 6 inventory, 4 commission, 2 HTTP flows; 11 new isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (117 files, 1,697 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **172 Flutter tests passing** (12 new); **both APKs build** |

**The tests the prompt asked for:**
- **Movement ledger integrity:**
  - Across purchase, adjustment, use in service, POS sale and refund return, the cached stock always equals the ledger's sum (5 = 5).
  - The sale movement points at the order line.
  - Editing or deleting a movement throws.
  - An adjustment that would go below zero is refused and changes nothing.
- **Transfer atomicity:**
  - A transfer writes −3/+3 with one group.
  - Too few at the sending branch moves nothing.
  - A failure injected after the "out" row rolls back both sides; stock at both branches and the movement count are unchanged.
- **Commission precedence:**
  - Six rules, one per level; switching them off one by one shows each next level winning.
  - Another barber never gets barber A's rules.
  - A same-category service skips item-only rules.
  - A newer rule takes over from its effective date.
- **Refund reversal:** three partial refunds of a 13.51 commission reverse −4.50, −4.50, −4.51 (exactly zero overall, base too), all pointing at the original earn.
- **Locked statements are immutable:** after approval, each of these fails with `COMMISSION_STATEMENT_LOCKED`:
  - editing or deleting the statement;
  - adding or removing a deduction;
  - rebuilding it;
  - detaching a line.

  Ledger fields can never be edited. A refund after approval leaves the locked total at 14.00 and shows −6.00 on the next statement.
- **Also covered:**
  - purchase orders received in parts (over-receiving refused, cost updated);
  - counts snapshot, keep sales made during the count, post only the variance, and report it;
  - one low-stock alert per dip, again after a refill;
  - percent / fixed / tips share / tiers;
  - nothing earned without a barber or with the feature off;
  - the HTTP flows and permissions: receptionist can't adjust, barber can't see stock, accountant builds, deducts, approves and exports;
  - PDF bytes and CSV rows; barbers read only their own statement in the app; a branch manager elsewhere gets 404;
  - rule validation;
  - isolation for 11 models;
  - staff-app screens: scan, use with an idempotency key, retail products have no "used" button, not-found message, statements, retry, Me tiles by feature.

## 9. Decisions and defaults (ADR-018)

- **Stock:**
  - an append-only ledger with a locked cache;
  - below zero only after sales and use in a service;
  - last received cost;
  - one alert per dip below the threshold.
- **Counts:** counts snapshot at start; variances only.
- **Commission rules:**
  - six precedence levels, newest effective rule within a level;
  - step tiers;
  - tips at 100% by default;
  - no barber on a line, no commission.
- **Statements:** at most 62 days, no overlaps; approval locks them; later refunds go into the next period.

## 10. Known limits and follow-ups

- **Average cost** (instead of last cost) and stock valuation reports can follow.
- **Supplier returns** are recorded as adjustments with a reason, not as a separate document.
- **Purchase-order PDFs** and sending orders to suppliers aren't built.
- **The staff app has no POS yet** (its POS tab is still a placeholder). Barcode scanning there is the stock check.
- **Commission rules don't target add-ons individually** (they follow the barber's or the salon's service rule).
