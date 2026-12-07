# Phase 16 — Digital wallet stamp cards and nearby alerts — Report

Status: **DONE in code, tests and builds.** Every gate passes (section 6). Apple Wallet and Google Wallet need the platform's own certificate and service account before they can issue real passes. Until then, every customer still gets the web card.

**Items for you:**
- **Apple Wallet:** in the Apple Developer account, create a Pass Type ID (e.g. `pass.app.smartbarber.loyalty`) and its certificate (`.p12` + password). Upload them, with Apple's WWDR certificate and your Team ID, in **Super Admin → Wallet → Apple → Configure**. Then press **Test**.
- **Google Wallet:** in the Google Pay & Wallet Console, get an Issuer ID and a service account with the Wallet Object Issuer role. Paste the issuer and the JSON key in **Super Admin → Wallet → Google**. Then press **Test**.
- **Prices I set** (change them in Super Admin → Plans & add-ons):
  - "Digital wallet cards": **QAR 49/month**.
  - "Nearby alerts": **QAR 59/month**.
- **Platform ceilings I set** (Super Admin → Wallet → Nearby limits): radius **5 km**, **1** alert a day, **3** a week, at least **24 h** apart. A salon chooses values at or below these. Its defaults are off, 1 a day, 2 a week, 24 h apart, skip if the customer booked today, and skip if they visited in the last 3 days.
- **Store review:** "Always" location needs Google Play's background-location form and a short video. Apple needs review notes. Both are written in `docs/release/app-stores.md`.
- **Not deployed:** barbers.athardesign.qa is unchanged. I'll deploy only when you say "deploy".

## 1. What the customer gets
- **Rewards → My digital card:**
  - The salon's stamp card in its own design: stamps, "N haircuts so far", stamps left or "reward ready", the reward, and terms.
  - **Add to Apple Wallet** (iPhone) or **Add to Google Wallet** (Android). The button shows "In … Wallet" once the card is added.
  - **Open web card**, which works on any phone and can be saved to the home screen.
  - The QR code and the short desk code the reception scans, with copy.
  - The card updates by itself after every paid visit, in the wallet as well (APNs push / Google object update).
- **"Welcome me when I pass by":**
  - An explanation and privacy note first. Then the system prompt (while using → always). Then the server consent. Then the geofences.
  - If only "while using" is allowed, the screen explains why "Always" is needed and offers **Open settings**.
  - Turning it off stops the server at once and removes the geofences.
  - The welcome opens booking. Opening it is reported, so the salon's report credits bookings made within 24 h.
- **States:** loading, empty ("no digital card here yet"), error with retry, a paused card, permission refused, server refusal, and offline (the app-wide banner).

## 2. What the salon gets (dashboard, side panels everywhere)
- **Loyalty → Wallet cards:**
  - KPIs: cards issued (and new in 30 days), added to Apple, added to Google, desk stamps in 30 days.
  - Provider status, and a live preview of each program's card.
  - **Card designer** drawer: presets, 10 stamp icons, 4 layouts, frames, empty styles, 5 colours, logo upload, wordmark, ar/en labels and terms, show visits / reward, card live on/off. A preview-language toggle shows the Arabic card in RTL.
  - **Desk scan** drawer: scan or type a code, see the card, stamp the visit. One stamp a day, retry-safe.
- **Loyalty → Nearby alerts:**
  - On/off.
  - Rules drawer with live validation against the platform caps.
  - One zone per branch: map link, "use branch location" or "my location", a radius slider with a ring preview, active hours, and the ar/en message with counters and a phone preview.
  - Report for 7/30/90 days: customers opted in, entries, sent, opened, attributed bookings, daily bars, and why alerts were skipped.
- **Locked:** without the add-on, both pages show a premium unlock panel with the monthly price. The owner gets **Buy in billing**; other roles see "ask the owner".

## 3. Super Admin
**Wallet** page:
- Apple (certificate upload, web-service URL to copy, last check, test).
- Google (issuer, service account, test).
- Nearby ceilings.
- Platform KPIs.

Secrets are encrypted at rest and never sent back to the browser.

## 4. Staff app
**Me → Stamp a card** shows only with the add-on and `wallet.stamp`. It scans the QR with the existing camera scanner, or takes a typed desk code. It shows the customer, stamps, haircuts and a reward-ready badge. **Stamp today's visit** sends one `Idempotency-Key`. "Already stamped today" and paused cards are handled.

## 5. How it is built
See ADR-021 for the full design. In short:
- Cards are a **view of the Phase 7 loyalty ledger**; nothing is counted twice.
- Providers sit **behind interfaces**, and their work runs in queued jobs.
- The phone only **reports** a geofence entry; the server **decides**. It checks consent, the zone, quiet hours, booked today, a recent visit, the cooldown, and the daily and weekly caps. Every skip is logged with its reason.
- **No location history** is stored.
- Tenant isolation: every new table has `salon_id`. The salon always comes from the subdomain or the `salon` query, and the customer from the token. The tests prove that Salon A cannot see or change Salon B's cards, zones or events.

| Layer | New |
|---|---|
| Schema | `wallet_settings`, `wallet_card_designs`, `wallet_passes`, `wallet_registrations`, `nearby_settings`, `nearby_zones`, `nearby_consents`, `nearby_events`; permission `wallet.stamp` |
| Backend | `Wallet` and `Nearby` modules; `AddonOffer`; `LoyaltyLedgerChanged` event; notification `nearby.welcome`; error codes `WALLET_*`, `NEARBY_*` |
| Dashboard | `Wallet/Index`, `Nearby/Index`, `Platform/Wallet`, `AddonUnlock`, `WalletCardPreview`; 273 ar/en keys |
| Mobile | `sb_api` wallet models and repositories; customer `features/wallet` (screen, `StampCard`, opt-in, geofence layer, background callback, `NearbyOpened`); staff `features/wallet`; 38 customer and 18 staff ar/en strings |
| Native | Android: location and boot permissions, geofence receivers and service, compileSdk 37. iOS: location usage strings, geofence registrant in AppDelegate, Podfile with `PERMISSION_LOCATION=1` |

API: `docs/architecture/api-map.md` → Phase 16.

## 6. Gates
| Gate | Result |
|---|---|
| Pint | pass |
| Larastan | pass, 0 errors |
| Pest (full suite) | 546 tests, 6,261 assertions: pass (the security crawl now also covers the wallet-pass routes) |
| `npm run lint` (ESLint + RTL + i18n) | pass (2234 keys) |
| `npm run build` | pass |
| `flutter analyze --fatal-infos` (sb_core, sb_api, sb_ui, customer, staff) | no issues |
| `flutter test` | sb_core 21, sb_api 17 (+4), sb_ui 6, customer 139 (+20), staff 68 (+5): all pass |
| Android debug APKs | customer and staff built |

New tests:
- **Backend:** `tests/Feature/Wallet/WalletCardTest.php` and `tests/Feature/Nearby/NearbyAlertsTest.php` (29 tests plus datasets).
  - Issuing, design validation, stamping from the POS and the desk, one a day, idempotency.
  - The PassKit web service, Apple/Google behind fakes, the public card.
  - Caps and a lowered platform cap, each skip reason, attribution.
  - Isolation, permissions and locked pages.
- **Flutter:**
  - `apps/customer/test/wallet_test.dart`: card, add-to-wallet links, first issue with an idempotency key, empty / error / paused states, opt-in order, permission refused, while-in-use hint, opt-out, server refusal, background report, deep link attribution.
  - `apps/staff/test/wallet_stamp_test.dart`.
  - `packages/sb_api/test/wallet_test.dart`.

## 7. Limits and what I could not do here
- Real Apple/Google issuance needs your certificate and service account. The signing, the PassKit protocol and the Google JWT are covered by tests with fakes and fixtures, not against Apple's or Google's servers.
- Geofences need a real phone to fire. The OS layer sits behind an interface. The callback's reporting logic is unit-tested, and the native setup follows the plugin's documented configuration.
- iOS builds were not run (no macOS here). The Podfile, Info.plist and AppDelegate changes follow the plugins' documentation.
- Maven Central rate-limited the Android build here. It passed after retries.
