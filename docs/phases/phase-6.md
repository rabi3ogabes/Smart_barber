# Phase 6 — POS, payments, invoices — Report

Status: **DONE**. The gate is met: nothing is updated on a completed sale, and a refund is a reversal. Every quality gate passes.

**Two items await you:**
- **Q11, the payment gateway:** I implemented Tap Payments as the default adapter, switched off until keys exist (ADR-011).
- **Phases 4–6 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Reception and managers: POS** (`/pos`, tablet-first)
- **Catalog:** search, tabs for Services, Add-ons and Products, category chips, and tiles with the branch price.
  - **Barber for services:** pick a barber for the next service; each line's barber can be changed in the cart.
- **Cart:** a side panel on tablets and desktops; a "Sale (n) · total" bar opening a sheet on phones.
  - **Customer:** walk-in or a search by name or phone. A customer's outstanding balance (Phase 4 no-show fees) can be added to the bill and is settled in the dues ledger.
  - **Lines:** product quantities; discounts listed with their reasons (and "approved" when a manager went above the limit).
  - **Totals:** subtotal, discount, VAT (included or added) and tip — all computed by the server.
- **Discount:**
  - **How:** percent or fixed, on the whole sale or one line, with a reason.
  - **Limit:** above the salon threshold (default 20 %) a receptionist gets "Ask a manager"; branch managers and up can go further.
- **Tip:** an amount and a barber; never taxed or discounted.
- **Take payment:** one or more rows (split payment).
  - The cash row takes the amount received, with quick-cash buttons and a live "change due" or "short by".
  - A balance line shows what is still to allocate.
  - **Payment link** sends a hosted checkout when online payments are on.
- **Paid:** total, "Give change: …", the invoice number, print receipt (80 mm), PDF, email, WhatsApp, and New sale.
- **Open drafts** can be resumed. A draft can be voided; a sale never.
- **Check out** in the booking drawer opens the POS pre-filled with the booking's agreed prices and barber. Paying moves the booking to completed and counts the visit.

**Invoices** (`/invoices`)
- Invoices and credit notes with filters (number or customer, type, dates).
- **Sale drawer:** lines, payments and refunds, every document with print / PDF / send.
- **Refund items:** choose units per line and the method to refund to, with a reason. This creates negative payment rows and a credit note; the original sale and invoice never change.

**Cash shifts** (`/cash-shifts`)
- **Open:** with the counted float.
- **During the shift:** paid in and paid out with reasons, and a live expected cash (float + cash sales − cash refunds + in − out).
- **Close:** with the counted cash and a live "matches / over / short" before confirming. One open shift per branch.
- **History:** expected, counted and difference for each closed shift.

**Sales report** (`/reports/sales`)
- Sales, net collected, refunds, tips and discounts (and VAT when charged) for a date range and branch.
- By payment method (payments, refunds, net).
- By barber (services, products, tips; net of refunded units). A barber with the report permission sees only their own row.
- The credit notes of the period with their reasons.

**Settings → POS & payments**
- Which payment methods the salon accepts. Online is available only when a gateway is configured.
- The discount approval threshold and **barber checkout** (permissions.md note 8).

**Products** (`/products`)
- Name AR/EN, SKU, barcode, category, price and tax class, and for sale or not.
- Stock comes with Inventory (Phase 13).

**Customers (API):** `GET /customer/invoices` (all salons) and a signed 30-day link to view or download each document.

## 2. Accounting rules, as enforced (ADR-011)

| Rule | Where |
|---|---|
| A completed sale is frozen; only the paid and refunded caches and the refund status change | `PosOrder` / `PosOrderItem` model hooks |
| A payment changes only pending → succeeded / failed; never deleted | `Payment` model hook |
| A refund is a new negative payment linked to the original | `RefundPayment` |
| Invoices, credit notes, cash movements and closed shifts are append-only | model hooks |
| Prices come from the server (PricingService, catalog, booking snapshot); only a tip is typed | `AddOrderItem`, `OpenOrder` |
| VAT per line after discount, half-up, one formula for quotes and POS | `Catalog\Pricing\TaxMath` |
| Payments must add up exactly to what is due; cash change is recorded | `CompletePosOrder`, `RecordPayment` |
| Cash needs the branch's open shift; expected cash is derived | `CompletePosOrder`, `ShiftReport` |
| Invoice and credit-note numbers are gapless per salon, kind and year | `InvoiceNumbers` (row lock inside the checkout transaction) |
| Checkout, refund and payment link are idempotent (key required on checkout and refund) | `idempotent` middleware, dashboard and API |
| Webhooks: signature on the raw body, stored once per event id, processed on a queue, amount and currency checked | `GatewayWebhookController`, `ProcessGatewayWebhook` |

## 3. Files created

| Area | Files |
|---|---|
| Migration | `2026_12_02_000100_create_pos_payment_and_invoice_tables` |
| Payment module (L1) | `Models/{PaymentMethod, Payment, GatewayWebhookEvent}`; `Enums/{PaymentMethodType, PaymentStatus, PaymentKind}`; `Actions/{RecordPayment, StartOnlinePayment, SettlePayment, RefundPayment}`; `Jobs/{ProcessGatewayWebhook, SendGatewayRefund}`; `Events/{PaymentSucceeded, PaymentFailed, PaymentRefunded}`; `Gateways/TapGateway`; `Support/{Gateways, PaymentMethods}`; `Http/Controllers/GatewayWebhookController`; `PaymentServiceProvider` |
| Core | `Core/Payments/GatewayWebhook`; the `PaymentGateway` contract extended; `FakePaymentGateway` rewritten |
| Inventory module (L4, catalog only) | `Models/{Product, ProductCategory}`, `Http/Controllers/Web/ProductController`, routes, `InventoryServiceProvider` |
| Pos module (L5) | `Models/{PosOrder, PosOrderItem, PosOrderDiscount, Invoice, InvoiceSequence, CashShift, CashMovement}`; `Enums/{OrderStatus, ItemType}`; `Actions/{OpenOrder, AddOrderItem, EditDraft, ApplyDiscount, CompletePosOrder, CreatePaymentLink, RefundOrderItems, CashShifts, SendInvoice}`; `Support/{OrderCalculator, InvoiceNumbers, Documents, InvoiceRenderer, OrderLock, OrderPresenter, PosAccess, PosSettings, SalesReport, ShiftReport}`; `Listeners/CompleteWhenPaidOnline`; `Events/{PosOrderCompleted, PosOrderRefunded}`; `Mail/InvoiceMail`; controllers `PosOrderController`, web `PosPageController`, `InvoiceController`, `CashShiftController`, `SalesReportController`, `PosSettingsController`, `PublicInvoiceController`, API `CustomerInvoiceController`; routes; `PosServiceProvider` |
| Catalog | `Pricing/TaxMath` (the shared tax and percent rule; `QuoteLine` now uses it) |
| Documents | `resources/views/invoices/{a4, receipt, mail}.blade.php`; `resources/fonts/IBMPlexSansArabic-{Regular,SemiBold}.ttf` |
| Dashboard | `Pages/Pos/Index.vue`, `Pages/Invoices/Index.vue`, `Pages/CashShifts/Index.vue`, `Pages/Reports/Sales.vue`, `Pages/Settings/Pos.vue`, `Pages/Products/Index.vue`; `Components/Pos/{PaymentModal, SaleDrawer, InvoiceActions}.vue` + `types.ts` |
| Tests | `tests/Feature/Pos/{PosEngineTest, PosApiTest}.php`; `tests/Concurrency/InvoiceNumberingTest.php`; `tests/Support/{PosFixture, checkout_once}.php` |
| Docs | `adr/011-payments-and-invoicing.md`, this report and `phase-6/*.png` |

## 4. Files modified

- **`ErrorCode`:** 17 POS and payment codes with AR/EN messages.
- **Config:**
  - `config/smartbarber.php` → `payments.gateway` (default `fake`) and `payments.tap.secret_key`.
  - A `webhooks` rate limiter.
- **Routes and providers:** web, API and root-domain signed invoice routes. `Menu`: Phase 6 shipped, plus Products, Sales report and POS & payments items.
- **`BookingDrawer.vue`:** a **Check out** / View sale button. `useJson` takes PATCH, extra headers and `newIdempotencyKey()`.
- **`DemoSalonBuilder`:** 3 products, an open shift, three sales (cash with change, card with tip, split) and a refund, all through the real actions.
- **Translations:** about 194 dashboard keys in `lang/{ar,en}.json`.
- **Tests:**
  - **Matrix route test:** encodes permissions.md note 8 (a barber's own POS access needs barber checkout).
  - **Tenant-isolation dataset:** +7 models (booking reviews, payment methods, products, POS orders, payments, cash shifts, invoices).
  - **Architecture allow-list:** `GatewayWebhookEvent`.
- **Composer:** `mpdf/mpdf` ^8.3 (ADR-011: dompdf cannot shape Arabic).

## 5. Migrations

Follows erd §7, §8 and §17. Additions to the ERD:
- **`invoices`:** `branch_id`, `lines_snapshot`, and `discount_amount` / `tip_amount`, so a document renders from its own snapshot.
- **`pos_order_items`:** the `due` type (settles the dues ledger) and `sort_order`.
- **`cash_shifts`:** `currency`, plus a generated `open_branch_key` with a unique index (one open shift per branch, enforced by the database).
- **`payments`:** `created_at` / `updated_at`.

| Table | Purpose |
|---|---|
| `payment_methods` | per salon: code, name AR/EN, type (cash, card_terminal, online, wallet, other), active, order |
| `payments` | append-only ledger, signed minor units (refunds negative, linked by `refund_of_payment_id`), status, provider and reference (unique together), tendered and change, shift, receiver |
| `gateway_webhook_events` | raw signed webhooks, unique per provider and event id, processed time, error |
| `product_categories`, `products` | POS product catalog (SKU unique per salon, barcode, price, tax class) |
| `pos_orders`, `pos_order_items`, `pos_order_discounts` | sale, line snapshots (name, unit price, tax rate, barber, refunded quantity), discounts (fixed or percent, reason, applied and approved by) |
| `invoice_sequences`, `invoices` | gapless counters; invoices and credit notes with seller, customer and line snapshots and the e-invoice placeholder |
| `cash_shifts`, `cash_movements` | drawer sessions (float, expected, counted, variance) and append-only paid in/out |

## 6. API endpoints

See `api-map.md` → Phase 6:
- **Staff POS:** 8 endpoints.
- **Invoices:** staff invoice send; customer list and show.
- **Webhooks:** `POST /api/v1/webhooks/payments/{provider}`.
- **Public:** signed `/i/{invoice}` (A4 HTML), `/receipt` and `/pdf`.
- **Dashboard and web:** 33 routes, including products and the 3 signed public links.

## 7. Screens

Dashboard screenshots were taken with Playwright against the seeded database, signed in as the branch manager. There were no console errors, and the 390 px mobile page had no horizontal scroll.

| Screen | |
|---|---|
| POS, Arabic: catalog | [01](phase-6/01-pos-ar.png) |
| Cart with a product, tip and discount | [02](phase-6/02-pos-cart-ar.png) |
| Split payment: cash with change, plus card | [03](phase-6/03-payment-split-ar.png) |
| Paid: change to give, invoice number, print / PDF / email / WhatsApp | [04](phase-6/04-paid-ar.png) |
| Invoices and credit notes | [05](phase-6/05-invoices-ar.png) |
| Sale drawer with the refund form | [06](phase-6/06-sale-refund-ar.png) |
| Cash shift: expected cash, paid in/out, close | [07](phase-6/07-cash-shift-ar.png) |
| Sales report: by method, by barber, refunds | [08](phase-6/08-sales-report-en.png) |
| POS in English, and on a phone | [09](phase-6/09-pos-en.png), [10](phase-6/10-pos-mobile-en.png) |
| A4 invoice PDF, 80 mm receipt PDF, credit note PDF | [11](phase-6/11-invoice-a4.png), [12](phase-6/12-receipt-80mm.png), [13](phase-6/13-credit-note-a4.png) |

States:
- **Loading:** busy buttons, drawer skeletons.
- **Empty:** no products or results, empty cart, no invoices, no shift, no sales, no refunds.
- **Error:** toasts with the server's message; the drawer has a retry.
- **Validation:** amounts, reasons, "payments must match", "short by", refund quantities.
- **No permission:** actions show only when allowed; another branch's or salon's sale is "not found".
- **Success:** toasts and the paid screen.

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **278 tests, 2,067 assertions, all passing** (28 new, including 7 new isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (85 files, 885 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` (no Dart changes this phase) | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **84 Flutter tests passing**; **both APKs build** |

**The tests the prompt asked for:**
- **Totals and VAT rounding:**
  - **Inclusive:** 5 % VAT with a QAR 10.00 order discount allocated 5.72 / 4.28; tax rounded half-up to 2.58 and 1.94.
  - **Exclusive:** 33.33 % off three products, tax added on top, tip untouched; a fixed discount is capped at the line.
- **Split payments:** card + cash with QAR 45.00 change, the shift linked to the cash row only, and gapless invoices 1, 2. Also refused:
  - payments that don't add up;
  - cash without a shift;
  - cash received less than the amount, with nothing half-written.
- **Partial refund:**
  - One of three units: a −45.00 payment linked to the original, which is untouched; the cash comes out of the shift; credit note `CN-…-000001` with its tax share (2.15).
  - **Limits:** too many units and the wrong method are refused.
  - **Refunding the rest:** the status becomes refunded, the credit notes' tax adds back exactly to the invoice's 6.43, the net payments are 0 and the shift balances.
- **Webhook replay:**
  - A payment link, then a signed webhook completes the draft and issues one invoice. The same delivery again answers "duplicate"; running the job again does nothing.
  - **Rejected:** a forged signature (401, stored, and it does not block the real event id), a wrong amount, and an unknown reference. Nothing is settled.
- **Invoice numbering under concurrency:** 10 OS processes complete 10 sales at the same instant and get exactly `INV-…-000001` to `…-000010`, stable over repeated runs. This test found a real deadlock (customer row and sequence-row lock upgrades), now fixed.
- **Idempotent payment retry:**
  - Checkout without a key gets 428; with the same key the retry returns the same sale, with one payment and one invoice.
  - A new key on a completed sale gets 409 `POS_ORDER_NOT_DRAFT`.
  - **Phone app (Flutter, Phase 5):** a network error on confirm retries with the same key.
- **Permission on discounts:**
  - A receptionist may give 20 % but not more (rolled back, `DISCOUNT_APPROVAL_REQUIRED`, also over HTTP).
  - A branch manager goes above it and is recorded as approver.

**Also covered:**
- **Immutability:** updating a sale, line, payment or invoice throws.
- **Booking checkout:** the agreed price survives a later catalog change, the visit is completed and counted, and lifetime spend is updated.
- **Balance due:** settled into the dues ledger.
- **Void:** drafts only.
- **Cash shift:** expected vs counted with paid in/out; closed shifts frozen; one open shift per branch.
- **Online refund:** sent by the queued job.
- **Barber checkout:** blocked until the setting is on.
- **Refund permission:** a receptionist is refused; an accountant is allowed.
- **Isolation:** another salon's sale, refund and PDF are 404.
- **Documents:** the PDF is a real `%PDF-`, the receipt shows the number, Arabic and VAT, email is queued with a signed link, and the WhatsApp link goes to the customer's number.
- **Signed links:** a public link works; a tampered id or signature gets 403.
- **Customer invoices:** listed and opened by the owner only.
- **Pages:** all render with the right figures; settings save.

## 9. Known limitations and tech debt

- **Gateway (Q11):**
  - Tap Payments is the default real adapter, written from Tap's API documentation and not yet exercised against Tap's sandbox (no keys here; the network is closed).
  - **To switch it on:** `PAYMENT_GATEWAY=tap`, `TAP_SECRET_KEY=…`, then check the webhook `hashstring` in the sandbox.
  - **Another gateway:** if you choose one, only `TapGateway` is replaced.
  - **The fake gateway** is refused in production, so online payment stays off there until then.
- **The payment-link checkout** is created in the request (the cashier needs the URL at once), with a 15 s timeout. It is the one gateway call not on a queue (ADR-011).
- **WhatsApp:** "send" opens a `wa.me` link for the cashier. Sending through the WhatsApp provider is Phase 11.
- **No stock yet:** products have no stock; selling one records no movement. Inventory (Phase 13) adds `RecordStockMovement` inside the checkout transaction.
- **E-invoicing:** the QR and `e_invoice_payload` are placeholders until Qatar's e-invoicing format applies.
- **Receipt page length:** receipt PDFs use a fixed 297 mm page; thermal printers cut at the content.
- **Report detail:** "by barber" splits refunded units proportionally (integer division), so it can differ from the credit notes by a minor unit on odd splits; the totals by method are exact.
- **Not yet in the staff app:** POS screens come in Phase 8; the endpoints are ready.
- **Not deployed:** Phases 4, 5 and 6 are not on https://barbers.athardesign.qa. The deploy needs:
  - the two new migrations;
  - `mpdf/mpdf` (installed by `composer install`);
  - write access to `storage/framework/cache/mpdf`.
  No new settings are required: online payment stays off.
