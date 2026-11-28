# ADR-011 — Payments, gateway and invoice documents

Status: Accepted (2026-11-28) · Phase 6 · The gateway choice is a **default awaiting the owner's answer to spec-review Q11** and is reversible (one adapter behind `PaymentGateway`). The ledger rules are not reversible once real money is recorded.

## Context
Phase 6 needs:
- Counter payments (cash, card terminal, wallet, other) and split payments.
- Refunds as reversals.
- An online gateway with webhooks.
- Gapless invoice numbers.
- Bilingual A4 and 80 mm documents.

Spec-review Q11 (which gateway) is still open. The Phase 6 prompt asks for "one real adapter chosen in the Phase 0 ADR", but no ADR named one. The spec-review's own recommendation is a GCC gateway that supports QAR, tokenisation and refunds by API.

## Decisions

### 1. Ledger (ADR-003 applied)
- **Payments are append-only.** The `Payment` model refuses any update except pending → succeeded / failed (with the provider reference and time), and refuses every delete.
- **Refunds are new negative rows** linked by `refund_of_payment_id`; a payment's refundable amount is derived from its refunds.
- **Completed POS orders are frozen.** Only `paid_amount` / `refunded_amount` caches and the refund status may change. Lines only gain `refunded_quantity`.
- **Invoices, cash movements and closed shifts** refuse updates.
- **Cash** stores the applied amount plus `tendered_amount` and `change_amount`; the change never enters the drawer. Expected cash is derived (`ShiftReport`), never typed in.

### 2. Totals and VAT
One rule, `TaxMath::split`, shared by catalog quotes and POS lines:
- Tax is computed per line on the amount after discount, rounded half-up.
- Inclusive prices have the tax extracted; exclusive prices have it added.

Discounts:
- Line discounts first.
- Then order discounts on what remains of the discountable lines (services, add-ons, products), allocated in proportion. Leftover minor units go to the first lines, so the parts always add up.
- Tips and balance-due lines are never discounted or taxed.
- **Approval threshold:** above the salon threshold (default 20 % of the discountable amount), the whole change is refused unless the user holds `pos.discount.above_threshold` in that branch. The approver is recorded.

### 3. Invoice numbers
`invoice_sequences` holds one row per salon, kind and year (in the branch's time zone). `InvoiceNumbers::next()` must run inside the checkout or refund transaction:
- It locks the existing row `FOR UPDATE`.
- It inserts the row only for the year's first document. Inserting first would take a shared lock and deadlock concurrent checkouts; the concurrency test found exactly that.
- A rolled-back checkout gives its number back, so numbers are gapless.
- Checkout also locks the customer row before writing payments (lock order: order → customer → payments → sequence) and retries deadlocks up to 3 times.
- **Proof:** `tests/Concurrency/InvoiceNumberingTest.php` races 10 checkouts in 10 OS processes and expects exactly numbers 1–10.

Credit notes have their own sequence (`CN-…`), negative amounts, and a link to the invoice.

### 4. Gateway
- **`PaymentGateway` contract:** `name`, `createCheckout(amount, description, returnUrl, webhookUrl, metadata)`, `refund`, `verifyWebhook(raw body, headers)`, and `parseWebhook` → `GatewayWebhook{eventId, type, reference, status, amount, currency}`.
- **`FakePaymentGateway`:** HMAC-SHA256 of the raw body keyed with the app key; local and test only, and refused in production.
- **`TapGateway`** (default real adapter, pending Q11): Tap Payments operates across the GCC, supports QAR, saved cards and API refunds.
  - **Charges:** `POST /v2/charges` with `source.id = src_all`, `post.url` (our webhook) and `redirect.url`.
  - **Refunds:** `POST /v2/refunds`.
  - **Webhook signature:** the `hashstring` header, an HMAC-SHA256 keyed with the secret key over `x_id…x_amount…x_currency…x_gateway_reference…x_payment_reference…x_status…x_created…`.
  - **Configuration:** off unless `PAYMENT_GATEWAY=tap` and `TAP_SECRET_KEY` are set.
  - **Must be checked against Tap's sandbox before go-live.**
- **Webhook intake** (`POST /api/v1/webhooks/payments/{provider}`):
  - **Signature:** verify it on the raw body.
  - **Store once:** unique per (provider, event id), then answer 200 immediately; a replay answers 200 and does nothing.
  - **Process later:** `ProcessGatewayWebhook` runs on the `webhooks` queue. It locks the event row, checks amount and currency against the payment, and settles idempotently.
  - **Bad signatures:** stored under a random id, so they can never block the real event id, and answered 401.
- **External calls are queued (rule 9),** with one exception: the request that needs the checkout URL calls the provider directly, with a 15 s timeout, and writes nothing if it fails. Refunds to the provider run in the queued `SendGatewayRefund`.
- **Card terminals** are recorded as `provider = terminal`, without integration (risks.md #5).

### 5. Documents
- **Library: mPDF.** dompdf cannot shape Arabic.
- **Font:** IBM Plex Sans Arabic (Latin included), bundled in `resources/fonts`.
- **One Blade template per layout** (A4, 80 mm receipt), used for the HTML page and the PDF.
- **Labels** are always bilingual: English · Arabic.
- **VAT lines** show only when tax applies (spec-review item 4).
- **Rendering** reads only the invoice's snapshots (seller, customer, lines), so later catalog changes or a customer's anonymisation never alter an issued document.
- **The QR is the e-invoicing placeholder:** today it encodes the signed public link; `e_invoice_payload` is reserved for a tax-authority payload.
- **Links** are signed and expire after 30 days (`/i/{invoice}`, `/receipt`, `/pdf`). They go out by queued email or as a `wa.me` link; sending through the WhatsApp provider is Phase 11.

## Consequences
- + The POS works with no gateway at all; online payment is one adapter away.
- + Numbers stay gapless under load, proven by the concurrency test.
- − Tap's exact signature string must be confirmed in its sandbox; if the owner picks another gateway (Q11), only the adapter changes.
- − mPDF adds about 30 MB to `vendor` (fonts). Receipt PDFs use a fixed 297 mm page; thermal printers cut at the content.
