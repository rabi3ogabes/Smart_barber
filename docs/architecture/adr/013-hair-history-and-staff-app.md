# ADR-013 — Haircut history, photo consent and the staff app's day

Status: Accepted (2026-11-28) · Phase 8 · The consent model is not reversible once real photos exist. The defaults are marked as such.

## Context
Phase 8 gives barbers their day on the phone, and customers "the same cut again" in one tap. That means storing what was done on each visit — including photos of a person's head. Photos are personal data, so consent and access rules come first.

## Decisions

### 1. Data
- **Styles: salon-level or platform defaults.**
  - `haircut_styles` rows have `salon_id` null for platform defaults (17 hair and beard styles, seeded by the migration).
  - The new `BelongsToSalonOrPlatform` trait reads `current salon OR platform` and writes only the current salon's rows. A platform row is read-only inside a salon. It fails closed without a tenant, like `BelongsToSalon`; the architecture test accepts either trait.
- **One record per booking.** `customer_hair_history` has a unique `booking_id`. Recording again corrects it.
  - **Contents:** hair and beard styles; guard numbers (`sides`, `top`, `back`, `neckline`, `beard`; 0–8 in half steps); length notes; products; a note visible to the customer; a private note for staff only.
  - **When:** allowed once the service has started (in service or completed).
- **Favourites:** `customer_favourite_styles`, unique per customer and style.

### 2. Photo consent (per salon, append-only)
- **The ledger.** `customer_photo_consents` holds `granted` / `revoked` rows with the policy version, the channel (`app` from the customer, `staff_device` in person) and the actor. The latest row decides.
- **Upload checks.** Every upload locks the ledger, refuses without a current grant (409 `PHOTO_CONSENT_REQUIRED`), and links the photo to the consent row it was taken under.
- **Revoking.** The visit photos' rows go immediately (nothing can be shown again). The files are deleted by the queued `PurgeCustomerPhotos` (storage is an external call, rule 9). *Default — the alternative was "keep existing, stop new"; deleting is the safer reading of "withdraw consent".*
- **Storage.** Photos are `media` rows: private, flagged `contains_pii`, served only as 10-minute signed URLs. Six photos per visit at most.
- **Per salon.** Consent at one salon never allows photos at another (tested).

### 3. Who sees what
- **Managers** see history by their branch scope.
- **Barbers ("own")** see a customer's card and history only if that customer has a booking with them, and record only their own bookings.
- **Photos** need `hair_history.photos.view`.
- **Private notes** need `customer.notes.private`, and are never sent to the customer.
- **Not found, not forbidden.** A refusal is 404, so nothing reveals that a record exists.
- **Today's bookings** for a barber are already limited to their own by the Phase 4 booking policy. Phase 8 adds tests proving it on the staff API.

### 4. "Same as last time"
- **The draft.** The last completed visit becomes a booking draft (`Booking\Support\LastVisit`, now shared with Home's "Book again"): same services, add-ons and bundles, and the same barber while they are bookable.
- **Suggested slots.** The availability engine finds up to 6 free start times over the next 14 days, with that barber first and any barber if they have nothing.
- **Nothing is reserved.** The app books through the normal booking endpoint, which re-quotes and re-checks the slot under the lock.

### 5. The barber's day
- **Handoff to the till.**
  - `POST /staff/bookings/{b}/sale` opens the booking's POS draft (one per booking) with the agreed prices.
  - The barber may add a service or add-on, priced by the server, with no slot change.
  - The sale is completed by whoever may take payment — usually reception. The response says whether this user could (`can_checkout`).
  - It is open to barbers without `pos.access`: they hand off, they don't take money.
- **Own revenue today:** the barber's lines on today's completed sales (salon time zone), net of refunded units, with tips shown apart. Computed by the server.
- **Live updates.**
  - **Server:** the apps authorise private Reverb channels with their bearer token (`/staff|customer/broadcasting/auth`); `/meta/app-config` publishes the public Reverb settings.
  - **Staff app:** subscribes to each of its branches' existing `booking.changed` channel. Payloads carry ids only; the app refetches through the authorised API. Pull-to-refresh always works without the socket.
  - **Client:** a small Pusher-protocol client in `sb_core` (`web_socket_channel`) handles ping/pong, reconnect with backoff, and per-channel authorisation.
- **No silent retries.** The staff app now sets `retry: noProviderRetry` like the customer app. Riverpod's default automatic retry hid errors behind spinners; the new error-state test exposed it.

## Consequences
- \+ Customers control their photos per salon, and withdrawing really removes them.
- \+ A barber's view is the minimum they need; managers keep the overview.
- \+ "Same as last time" is one tap to a confirmed time, with the server deciding price and availability.
- − Payment on the barber's phone waits for the staff-app POS (checkout stays at the till for now).
- − Photos are compressed on the phone (1600 px, quality 82). Server-side variants (thumbnails) come with the media pipeline work.
