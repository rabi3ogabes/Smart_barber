# Phase 8 — Staff app and haircut history — Report

Status: **DONE**. Every quality gate passes (section 8).

**Items for you:**
- **Defaults I chose:** see section 9; all are in ADR-013.
- **Taking payment on the barber's phone is not in this phase.** The barber hands the sale to the till, where reception takes payment as today.
- **A Phase 7 bug found and fixed:** the Arabic punch-card ring showed "5 / 4" instead of "4 / 5" (section 4).
- **Phases 4–8 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Barbers: the staff app**
- **Today:**
  - my takings today (sales, tips, services — server figures);
  - the customer **in the chair**, **next up**, and the day's **timeline** with status badges;
  - pull to refresh, plus **live updates** (Reverb) when any booking in my branches changes;
  - loading, empty ("No bookings today") and error-with-retry states.
- **A booking:**
  - **Customer arrived → Start service → Complete**: only the actions the server allows, each with an Idempotency-Key.
  - **Add a service or add-on** from the branch menu (server prices); it lands on the booking's sale.
  - **Complete** opens the **history capture sheet**:
    - hair and beard style chips, guard numbers (sides / top / back steppers) and products;
    - a note for the customer and a private note;
    - the camera — available only with the customer's photo consent. Otherwise, **"Customer agrees to photos"** records consent given in person, then the camera opens.
  - **Save and continue → the sale:** the server's lines and total, and either "Ready to take payment at the till" or "Sent to reception".
- **Customer card** (from a booking or the Customers tab):
  - visits, no-shows and amount owed, with photo-consent and tag badges;
  - preferred barber and notes (by permission);
  - the **last style**, with guards, products, notes and photos;
  - favourite styles, **loyalty status** (card progress, reward ready), and the visit history.
- **Customers:** search by name or phone (the server limits what each role sees).
- **Me → My schedule** (the next 14 days of working hours) **and Time off** (my requests with status, a request form with dates, type and reason, and cancelling a pending request).

**Customers: the app** (Visits → **History**)
- **Same as last time:** the last visit's services and barber, with the next free times as chips.
  - Tapping a time goes straight to the booking summary (re-quoted by the server); "Choose another time" opens the time step.
  - If the barber is busy for two weeks, the times shown are with another barber, and the card says so.
- **Visit timeline:** date, style, barber and price, with a photo thumbnail when there is one.
- **Visit detail:** photos (swipe), styles with a **favourite heart**, services, guard numbers, products, the barber's note, and "Same as last time".
- **"Keep photos of my cuts here":** this salon's photo consent. Turning it off asks first, then deletes the photos.

## 2. Rules, as enforced (ADR-013)

| Rule | Where |
|---|---|
| A photo is stored only under the customer's current consent at this salon; it is linked to that consent row | `AddHistoryPhoto` (ledger locked) |
| Consent is per salon and append-only; revoking removes the photos (rows now, files by a queued job) | `RecordPhotoConsent`, `PurgeCustomerPhotos` |
| Photos are private PII media, served only as 10-minute signed URLs | `StorageService`, `HistoryPresenter` |
| A barber records only their own bookings, and sees only customers they serve; anything else is 404 | `HairAccess`, booking policy |
| Private notes never reach the customer | `HistoryPresenter::forCustomer` |
| One record per booking, written once the service has started | unique `booking_id`, `RecordHairHistory` |
| Platform styles are read-only inside a salon | `BelongsToSalonOrPlatform` |
| "Same as last time" reserves nothing; booking re-prices and re-checks | `SameAsLastTime`, normal booking flow |
| The handoff never takes money; items are priced by the server | `StaffBookingSaleController` |
| Live updates carry ids only; channels are authorised per user | `routes/channels.php`, `/staff/broadcasting/auth` |

## 3. Files created

| Area | Files |
|---|---|
| Migration | `2026_12_04_000100_create_hair_history_tables` (+ 17 platform styles) |
| Core | `Tenancy/BelongsToSalonOrPlatform`, `Tenancy/SalonOrPlatformScope` |
| HairHistory module (L5) | `Models/{HaircutStyle, HairHistory, HairHistoryPhoto, PhotoConsent, FavouriteStyle}`; `Actions/{RecordHairHistory, AddHistoryPhoto, RecordPhotoConsent, ToggleFavouriteStyle, SameAsLastTime}`; `Jobs/PurgeCustomerPhotos`; `Support/{HairAccess, HistoryPresenter, CustomerCard}`; controllers `StaffHairController`, `CustomerHairController`; routes; `HairHistoryServiceProvider` |
| Booking / Pos / Loyalty | `Booking/Support/LastVisit` (shared with Home); `Pos/Http/Controllers/Api/{StaffBookingSaleController, StaffRevenueController}`; the staff customer-loyalty endpoint |
| sb_core | `realtime/realtime_client.dart` (Reverb / Pusher protocol) |
| sb_api | `models/{hair, staff_work}.dart`, `repositories/{staff_work, hair}_repository.dart`; `AppConfig.realtime` |
| Staff app | `features/today/{today_screen, today_providers, live_updates}`, `features/booking/{booking_screen, history_capture_sheet, sale_screen, booking_providers}`, `features/customers/{customers_screen, customer_card_screen}`, `features/schedule/schedule_screen` (schedule and time off), `features/common/{async_view, display}` |
| Customer app | `features/history/{history_tab, hair_record_screen, history_providers}` |
| Tests | `tests/Feature/HairHistory/HairHistoryTest.php`, `tests/Feature/Realtime/BroadcastAuthTest.php`; staff `test/{work_test, work_golden_test, work_fixtures, fake_api}.dart`; `sb_core/test/realtime_client_test.dart`; customer history tests and goldens |
| Docs | `adr/013-hair-history-and-staff-app.md`, this report |

## 4. Files modified

- **Booking:** the staff booking payload now carries `branch`. Home's "Book again" uses `LastVisit`.
- **API:** `meta/app-config` gains `realtime`; broadcasting auth routes for both apps.
- **`ErrorCode`:** 5 codes with AR/EN messages.
- **Staff app:**
  - Today and Customers replace their "coming soon" placeholders; Me links to My schedule and Time off; new routes.
  - `retry: noProviderRetry` (it was missing, so failed calls were retried silently).
  - About 100 ARB strings.
- **Customer app:**
  - Visits has a third tab, History; route `/appointments/style/:id`.
  - `BookingDraft.repeat()`.
  - 27 ARB strings.
  - **Phase 7 fix:** the Arabic punch count is wrapped in Unicode directional isolates. The Phase 7 Arabic ring showed "5 / 4" — a real bug, now fixed in both apps and visible in the regenerated golden.
- **`DemoSalonBuilder`:** style records for three past visits and one in-person photo consent.
- **Tests:**
  - **Tenant-isolation dataset:** +4 models (hair history, photo consents, favourites, photos). Platform styles have their own isolation test, since salon B's styles must not show while platform styles must.
  - **Architecture test:** accepts the platform-default trait.

## 5. Migrations

Follows erd §11, with additions:
- **`customer_photo_consents`:** `salon_id`, plus actor columns.
- **`hair_history_photos`:** `salon_id`.
- **`customer_hair_history`:** soft deletes.

| Table | Purpose |
|---|---|
| `haircut_styles` | name AR/EN, kind (hair, beard), category, image, mapped service, active, order; `salon_id` null = platform default |
| `customer_hair_history` | one per booking: barber, styles, guard numbers, length, products, private and visible notes |
| `customer_photo_consents` | append-only grant / revoke per salon, policy version, channel, actor |
| `hair_history_photos` | media, angle, and the consent row it was taken under |
| `customer_favourite_styles` | customer × style |

## 6. API endpoints

See `api-map.md` → Phase 8:
- **Staff:** 11 endpoints (handoff, revenue, styles, card, history, loyalty, consent, record, photos, broadcasting auth).
- **Customer:** 9 endpoints (history list and detail, styles, favourite put/delete, consent get/put, same as last time, broadcasting auth).

## 7. Screens

Goldens (also the screenshots), at 390 × 844, in Arabic and English:

| Screen | |
|---|---|
| Staff · Today: takings, in the chair, next up, timeline | [EN](../../apps/staff/test/goldens/today_en.png), [AR](../../apps/staff/test/goldens/today_ar.png) |
| Staff · Customer card: badges, last style, favourites, loyalty, history | [AR](../../apps/staff/test/goldens/customer_card_ar.png), [EN](../../apps/staff/test/goldens/customer_card_en.png) |
| Staff · History capture sheet: style chips, guard numbers, notes | [AR](../../apps/staff/test/goldens/capture_ar.png) |
| Customer · Visit detail: styles with favourites, guards, the barber's note, Same as last time | [AR](../../apps/customer/test/goldens/hair_record_ar.png), [EN](../../apps/customer/test/goldens/hair_record_en.png) |
| Customer · My rewards (Phase 7, Arabic count fixed) | [AR](../../apps/customer/test/goldens/rewards_ar.png) |

States:
- **Loading:** skeletons on Today, the card, the sheet's chips, history and consent.
- **Empty:** no bookings today, no customers found, no history, no shifts, no time off, nothing to repeat.
- **Error:** error with retry everywhere (tested on Today); toasts with the server's message on actions.
- **Validation:** time-off dates, style kind, guard keys.
- **No permission:** another barber's booking or customer is "not found"; the camera is off without consent.
- **Success:** messages and the handoff screen.

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **344 tests, 2,433 assertions, all passing** (17 new: 10 hair history, 3 broadcasting auth, 4 isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (88 files, 1,060 keys) / 0 errors / passed (no dashboard changes this phase) |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **111 Flutter tests passing** (22 new: staff app flows and goldens, customer history, the realtime client); **both APKs build** |

**The tests the prompt asked for:**
- **Consent enforcement:**
  - **No consent:** a photo upload is refused (409) and no file is stored.
  - **Consent in person:** the photo is stored private and PII-flagged, linked to the consent row.
  - **Revoked in the app:** the photos are removed, the purge job is queued for exactly that file, and further uploads are refused. The ledger keeps both rows with their channels.
  - **Per salon:** consent at salon A doesn't allow photos at salon B.
  - **Staff app:** a refused upload switches the camera back to "ask for consent".
- **A barber sees only their own bookings unless permitted:**
  - the staff bookings list for a barber has only their booking, while a branch manager sees both;
  - a barber's card and history for a customer they never served are 404, while the manager sees them;
  - recording another barber's booking and opening another barber's sale are 404.
- **History API:**
  - **Staff:** sees the private note.
  - **Customer:** sees style, barber, price, the visible note and a signed photo URL, and never the private note.
  - **Other accounts:** another account gets 404 on the record and an empty list.
  - **Recording:** one record per booking (corrections update it); refused before the service starts and for a beard style in the hair slot.
  - **Styles and favourites:** platform plus own-salon styles but not another salon's; favourites are idempotent.
  - **Same as last time:** the same services and barber with 6 suggested slots; 404 when there is nothing to repeat.
- **Also covered:**
  - the handoff (server-priced add-on, own revenue after checkout);
  - broadcasting auth (own branch signed, another salon's refused, a token required);
  - the realtime client (subscribe, auth, ping/pong, events, bad input);
  - **staff app flows:** Today with a live refetch; arrive → start → complete → capture with consent and a photo → handoff, with idempotency keys; add-on; customer card; time-off validation; error with retry;
  - **customer app:** history timeline, detail, favourite, Same as last time to the summary, withdrawing consent, and empty history.

## 9. Decisions and defaults (ADR-013)

- **Revoking photo consent deletes the salon's photos of the customer.** The alternative: keep the old ones and stop new ones.
- **Barbers see history only for customers they have served or are serving.**
- **Photos:** at most 6 per visit; signed links last 10 minutes; compressed on the phone (1600 px).
- **Guard numbers:** sides, top, back, neckline, beard; 0–8 in half steps.
- **Handoff:** the barber opens and adds to the sale; payment stays at the till.
- **Live updates** reuse the branch booking channel; screens still pull to refresh.

## 10. Known limits and follow-ups

- **Payment on the barber's phone:** it needs the staff-app POS. Checkout is at the till for now.
- **POS and Queue tabs** in the staff app are still "coming soon" (the queue is Phase 10).
- **Dashboard view of hair history:** none yet; managers use the staff app's customer card.
- **Photo thumbnails / variants:** come with the media pipeline work.
