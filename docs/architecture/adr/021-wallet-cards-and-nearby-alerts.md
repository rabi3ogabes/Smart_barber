# ADR-021 — Digital wallet stamp cards and nearby alerts

Status: accepted (Phase 16)

## Context
Salons want the "digital stamp card" that beauty salons already offer: the customer keeps it in
the phone's wallet, sees stamps and how many haircuts they have had, and it updates by itself.
They also want a short welcome when a customer passes near the salon. Both must be fully
controlled from the dashboard, sold as add-ons, and safe for privacy.

The user's choices (Phase 16 brief):
- Wallets: **Apple Wallet + Google Wallet + a web card** for every other phone.
- Nearby: **geofences in the customer app**, with the wallet pass location as a passive extra.
- Control: **the salon admin sets values within platform limits**. The Super Admin sets the
  ceilings.
- Every create/edit/settings action in the dashboard opens in a **side panel** (`SbDrawer`).

## Decision

### 1. The card is a view of the loyalty ledger, not a new ledger
- `wallet_passes` holds one row per customer and punch-card program. It has an unguessable 40-char
  token, a short desk code, and the Apple/Google added times. Stamps, rewards and visits are
  always read from the Phase 7 loyalty ledger. A card never stores a balance (rule 4).
- A POS sale already earns a punch through the loyalty listener. `RefreshOnLedgerChange` then
  queues `RefreshWalletPass`, which pushes the update to Apple (APNs) and Google (object PATCH)
  in a queued job (rule 9).
- The desk scan (dashboard, staff app) stamps a visit paid outside the POS through the same
  ledger: one per customer per day (`WALLET_ALREADY_STAMPED`), with an `Idempotency-Key`.
- Only punch-card programs can have cards; a points program has no stamps to show.

### 2. Three ways to hold the card
| | How | Update |
|---|---|---|
| Apple Wallet | Signed `.pkpass` (PassKit, the platform's certificate) + PassKit web service at `/api/v1/wallet/v1/*`, authenticated per pass by `ApplePass {token}` | APNs push → the device fetches the new pass |
| Google Wallet | Loyalty class per program, object per card, "Save to Google Wallet" JWT link (service account) | REST PATCH of the object |
| Web card | `/w/{token}` on the root domain: works on any phone, can be added to the home screen | Always live |

The providers sit behind `AppleWallet` and `GoogleWallet` interfaces. When a provider is not
configured, its link is null and the apps show only the web card. Platform credentials live in
`wallet_settings`: the `.p12` and private keys are encrypted at rest and never sent back to the
browser. The Super Admin manages them at `admin.{domain}/wallet`, including a "test" button.

### 3. Card design is data
`wallet_card_designs` holds one design per program: layout, stamp icon from a fixed catalog
(`StampIcons`), frame, empty style, five colours, wordmark, ar/en labels, logo and toggles.
`CardDesign::normalize` validates every value, so unknown keys and bad colours fall back to
defaults. Design colours are the salon's brand data, like a logo; they are not UI tokens. The
dashboard preview, the web card, the pass images and the Flutter `StampCard` all draw from the
same JSON.

### 4. Nearby alerts: the phone reports, the server decides
- The customer opts in from "My digital card". The app explains first, then asks for location in
  the order the platforms require (when-in-use, then always), then sends the server consent
  (`nearby_consents`). Only then does the server return the zones.
- The app registers OS geofences (`native_geofence`: iOS region monitoring, Android Geofencing
  API). They are capped at 18 per app (iOS allows 20). Their ids are `sbn|{salon}|{zone}`, so
  the background callback needs no other state.
- On an entry, the background isolate reports `POST /customer/nearby/entries` with a unique
  `event_id` and the stored session, using 8-second timeouts (iOS gives about 30 s). The app
  never shows a notification itself.
- `RecordEntry` decides inside a transaction with the consent row locked. It skips the alert
  for any of these reasons:
  - `disabled`
  - `no_consent`
  - `outside_zone`: the reported position is beyond radius + 300 m drift
  - `quiet_hours`: outside the zone's active hours, in the branch timezone
  - `booked_today`
  - `recent_visit`
  - `cooldown`
  - `daily_cap` / `weekly_cap`

  Each skip is recorded with its reason, and the salon's report shows the reasons. A repeated
  `event_id` returns the first decision. A sent alert goes through the notification hub
  (`nearby.welcome`, queued push + in-app) with the link `smartbarber://book?nearby={event}`.
  Opening that link marks the event opened, and a booking made within 24 h is attributed to
  it (`AttributeBooking`).
- **Limits:** the platform sets ceilings: max radius (5 km), per day (1), per week (3), and
  minimum gap (24 h). Each salon sets its own values at or below them. A ceiling lowered later
  applies at decision time, even to salons that saved a higher value: `RecordEntry` uses the
  lower of the two.

### 5. Selling it
`wallet_cards` (QAR 49/month) and `nearby_alerts` (QAR 59/month) are Phase 14 add-ons with
features of the same name. The Super Admin can grant them, or the salon owner buys them from
billing. A salon without the add-on still sees the menu items, which open a luxury "unlock"
panel with the price and benefits (`AddonUnlock`). Every API checks the feature.

## Privacy
- No location history is stored. An event keeps the zone, the time and the decision. The reported
  coordinates are used only for the drift check and are not saved.
- Opting out stops alerts at once on the server and removes the geofences from the phone.
- Store review notes for "Always" location are in `docs/release/app-stores.md`.

## Consequences
- Background refresh in the geofence isolate can race the foreground app's token refresh. The
  auth interceptor serialises refreshes per isolate; in the worst case one entry is not
  reported and the next entry retries. Nothing is sent twice, because the server deduplicates
  `event_id`.
- iOS builds need `PERMISSION_LOCATION=1` for permission_handler (Podfile) and the two
  `NSLocation*` strings. The Swift Package build picks them up from Info.plist.
- Real Apple/Google issuance can only be verified with the platform's certificates and service
  account. Tests use fake providers behind the interfaces.
