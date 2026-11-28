# Phase 10 — Smart features — Report

Status: **DONE.** Every quality gate passes (section 8).

**Items for you:**
- **No reminder or push leaves the server yet.** Reminders, "you're next" and "your turn" are decided, recorded and tested. They go through the notification contract, which stays a log stub until Phase 11 connects push and WhatsApp.
- **Defaults I chose** (all in ADR-015, all salon settings):
  - remind 3 days before; at most one reminder every 30 days; quiet hours 21:00–10:00; snooze 7 days;
  - match weights 25 / 25 / 15 / 15 / 15 / 5;
  - at most 30 people waiting.
- **Reception walk-ins need a phone number** (to link the customer, the booking and notifications). Say if you want name-only walk-ins.
- **Phases 4–10 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Customers (app)**
- **"Time for a fresh cut?"** on Home, when the salon expects you back: "You usually come every 28 days — we expected you around 29 Nov."
  - **Book now** opens "Same as last time" with the next free times.
  - **Remind me later** snoozes the reminder.
  - The reminder's link `smartbarber://rebook` opens the same screen.
- **Walk-in queue.**
  - **Before joining:** Home shows the wait right now ("About 25 min wait right now"). The queue screen shows the wait for your services, at your branch, before you join.
  - **Joining:** pick services and, optionally, a barber, then **Join now**.
  - **In line:** your number, how many are ahead, and "Your turn around 11:20". It updates live, with a fallback poll.
  - **When called:** "It's your turn! Please go to Yousef." In the chair: "Enjoy your cut."
  - **Leave the queue** asks first.
  - **When it can't take you:** the server's message ("The queue is closed for today. Please book a time instead.").
- **Barber step when booking:** each barber shows "82% match" (the top one "Best match · 82%") with its two main reasons ("Your preferred barber · Free at 14:00 today"). Barbers are sorted best first, under the note "a guide, not a guarantee".

**Barbers (staff app — the Queue tab replaces its placeholder)**
- **The board:** today's barbers (free now, or in the chair / booked until a time) and the line in serving order.
  - **Each entry:** priority badge, services, estimate, the barber they asked for or are likely to get, and any reason they were moved.
- **Call next to my chair; start and finish my own walk-ins.** Starting books the time from now with the barber, so the chair, till and history work as for any visit.
- **Live:** refreshes on every queue or booking change.

**Reception and managers (staff app and dashboard → Queue)**
- **Add a walk-in:** name, phone, services, optional barber, and priority (normal, VIP, has an appointment).
- **Running the line:** call next per barber, call someone to a specific barber, start, finish, and "left without service".
- **Move someone** to a new place; a reason is required and audited.
- **Dashboard → Settings → Smart features:**
  - **Reminders:** timing, quiet hours, cap, how late to remind, and the snooze length.
  - **The match:** the six weights (validated: not all zero).
  - **The queue:** the most people waiting at once.
  - **Last 30 days:** customers with a prediction, reminders sent, booked after a reminder, and snoozed.

## 2. Rules, as enforced (ADR-015)

| Rule | Where |
|---|---|
| Usual gap = median of the gaps between the last ≤ 6 completed visits; at least 2 visits; 7–120 days, otherwise no guess | `IntervalPredictor` (pure), `ComputeCustomerInsights` (nightly 02:10) |
| One reminder per expected date, `offset` days before. Never in quiet hours, after `late_days`, with reminders off in the app, or with a booking coming; at most one per `cap_days` | `SendRebookingReminders` (hourly :15) |
| "Remind me later": nothing until the snooze ends, then one more (the cap doesn't block what the customer asked for) | `SnoozeRebooking`, `SendRebookingReminders` |
| A booking within 30 days marks the reminder "booked"; no action in 14 days → "ignored" | `SmartListeners::bookingCreated`, nightly job |
| Match = weighted average of the facts that apply, 0–100; reasons only from true facts, biggest first; weights from settings | `MatchScorer` (pure), `MatchingService` |
| The line: priority, then position; estimates from barbers' remaining working time, bookings and service durations; recalculated on every queue change and booking change | `QueueEstimator`, `SmartListeners::bookingChanged` |
| Every queue change locks the branch row; one open entry per customer; full and closed lines are refused | `ManageQueue` |
| Starting creates a normal booking (source `queue`) through the booking engine's lock; if the entry moved meanwhile, it is cancelled again. Completing or cancelling that booking elsewhere closes the entry | `ManageQueue::start`, `syncFromBooking` |
| Barbers act only for their own chair; reorder, assign, walk-ins and "left" need full queue.manage; refusals are 404 | `QueueAccess` |
| Moving someone needs a reason, stored and written to the audit log | `ManageQueue::reorder` |
| "You're next" once per entry; "your turn" when called; live events carry ids only | `QueueEstimator`, `QueueChanged`, `QueueEntryUpdated` |
| Tenant isolation | `BelongsToSalon` on the three new models, in the isolation dataset |

## 3. Files created

| Area | Files |
|---|---|
| Migration | `2026_12_06_000100_create_smart_tables` (`customer_insights`, `rebooking_reminders`, `queue_entries`, `services.specialty`) |
| Smart module (L6) | `Models/{CustomerInsight, RebookingReminder, QueueEntry}`; `Actions/{ComputeCustomerInsights, SendRebookingReminders, SnoozeRebooking, ManageQueue}`; `Support/{IntervalPredictor, RebookingSettings, MatchScorer, MatchingService, QueueEstimator, QueueAccess, QueuePresenter, CustomerContext}`; `Events/{QueueChanged, QueueEntryUpdated}`; `Listeners/SmartListeners`; controllers `Api/{CustomerRebookingController, CustomerQueueController, BarberMatchController, StaffQueueController}`, `Web/{QueuePageController, SmartSettingsController}`; `routes/{api, web}.php`; `SmartServiceProvider` |
| Dashboard | `Pages/Queue/Index.vue`, `Pages/Settings/Smart.vue` |
| sb_api | `models/smart.dart`, `repositories/{smart, staff_queue}_repository.dart` |
| Customer app | `features/smart/{smart_providers, rebook_screen, queue_screen, home_smart_cards}.dart` (incl. the app's first Reverb client, on the customer's private channel) |
| Staff app | `features/queue/{queue_providers, queue_screen}.dart` |
| Tests | `tests/Unit/SmartTest.php`, `tests/Feature/Smart/{Rebooking, Matching, Queue}Test.php`; customer `test/{smart_test, smart_golden_test}.dart`; staff `test/{queue_test, queue_golden_test}.dart` |
| Docs | `adr/015-smart-features.md`, this report |

## 4. Files modified

- **Core:**
  - `ErrorCode`: 4 queue codes with AR/EN messages.
  - `Menu`: phase 10 shipped (Queue) and "Smart features" under Admin.
  - `routes/console.php`: `smart:insights` and `smart:rebooking-reminders`.
- **Booking:** Home's `features` adds `rebooking` and `smart_queue`.
- **HairHistory:** the style-category → specialty map moved to `HaircutStyle::CATEGORY_SPECIALTY`, shared by AI Studio and matching.
- **Staff:** `Barber` documents `rating_avg` / `rating_count`.
- **Customer app:**
  - Home cards for rebooking and the queue.
  - Match badges and reasons in the barber step.
  - Routes `/home/rebook` and `/home/queue`; deep links `smartbarber://rebook` and `://queue`.
  - 36 ARB strings.
- **Staff app:**
  - The Queue tab is real; a `queueEvents` stream.
  - 45 ARB strings (2 "coming soon" strings removed).
  - The shell goldens now show the POS placeholder.
- **Dashboard:** 80 lang keys in each language (queue, smart settings, match reasons).
- **Tests:**
  - **Isolation dataset:** +3 models.
  - **Home features assertion:** updated for the two new flags.
  - **Customer fixtures:** answer barber matches.
- **Docs:** `erd.md` §13 as built, `modules.md` Smart, `api-map.md` Phase 10.

## 5. Migrations

| Table | Purpose |
|---|---|
| `customer_insights` | per customer: visits counted, usual gap, last visit, expected next visit, last reminded, snoozed until, computed at |
| `rebooking_reminders` | what was sent for which expected date, and the outcome (pending, booked, snoozed, ignored) with the booking it led to |
| `queue_entries` | branch, customer, services, preferred and assigned barber, booking, status, priority, position, duration, estimate, timestamps, "you're next" sent at, source, reason for a move |
| `services.specialty` | optional specialty, compared with barbers' specialties |

## 6. API endpoints

See `api-map.md` → Phase 10:
- **Customer:** 7 endpoints (matches, rebooking, snooze, queue overview, estimate, join, leave).
- **Staff:** 9 endpoints (board, walk-in, call next, call, assign, start, finish, left, reorder).
- **Dashboard:** 2 pages, and the board's JSON on the session.
- **Live:** `queue.changed` and `queue.updated`.

## 7. Screens

Goldens (also the screenshots), at 390 × 844:

| Screen | |
|---|---|
| Home with "Time for a fresh cut?" and the queue card | [EN](../../apps/customer/test/goldens/home_smart_en.png), [AR](../../apps/customer/test/goldens/home_smart_ar.png) |
| Queue: my place, ahead, estimate, leave | [AR](../../apps/customer/test/goldens/queue_place_ar.png), [EN](../../apps/customer/test/goldens/queue_place_en.png) |
| Queue: join with services and barber | [AR](../../apps/customer/test/goldens/queue_join_ar.png), [EN](../../apps/customer/test/goldens/queue_join_en.png) |
| Staff: the board (reception) | [EN](../../apps/staff/test/goldens/queue_board_en.png), [AR](../../apps/staff/test/goldens/queue_board_ar.png) |

States:
- **Loading:** skeletons on the board, queue screen, rebook screen and menus.
- **Empty:** nobody waiting; no barber working; no branch; no prediction (no card); no close match.
- **Error:** error with retry (tested on the staff board); server messages for closed, full or already joined.
- **Validation:** reason required to move someone; walk-in name, phone and services; settings ranges.
- **No permission:** barbers see no manager actions; other branches and chairs are 404.
- **Success:** "You're in the queue", "Added to the queue", "We'll remind you again in a few days".

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **392 tests, 2,832 assertions, all passing** (32 new: 11 unit, 6 rebooking, 3 matching, 9 queue and dashboard, 3 isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (91 files, 1,166 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **147 Flutter tests passing** (20 new); **both APKs build** |

**The tests the prompt asked for:**
- **Interval prediction:**
  - **The arithmetic** (unit): needs 2 visits on different days; median of the gaps (an even count averages the middle two); one 90-day holiday among 21-day gaps still gives 21; only the last 6 visits count; under 7 or over 120 days gives no guess.
  - **The nightly job:** gaps 21, 28 and 30 give 28, and the next visit is expected 28 days after the last; a single visit gives no prediction.
- **The cap on reminders:**
  - none 4 days early, and none at 22:00 (quiet hours);
  - one at 10:30, then none again for the same date;
  - none with reminders off, and none with a booking coming;
  - after a moved prediction, still none within 30 days — until a 7-day cap setting lets one through;
  - snooze: none during it, one when it ends (despite the cap); a booking marks it "booked".
- **Scoring:**
  - **The weights** (unit): defaults add to 100; weighted average 67.5 → 68; factors that don't apply are left out (87.5 → 88); the salon's weights are followed and 0 switches a factor off; weights are clamped to 0–100; reasons are only true facts, biggest first.
  - **Against real data:** the preferred specialist scores 68 with "Specialises in Fades · Your preferred barber · Free {day} at 10:00"; the barber with 4 visits scores 59 with "You've visited 4 times …"; custom weights flip the order (100 / 0); a busy, fully booked day lowers availability and load (57 vs 72).
- **Queue estimate recalculation:**
  - **Three walk-ins:** 11:00, 11:35 and 12:10 (the third asked for the busy barber).
  - **After a booking change:** cancelling the appointment recalculates at once (11:00, 11:00, 11:35).
  - **As time passes:** at 12:50 everyone moves past the 13:00–13:30 break (13:30, 13:30, 14:05).
- **Also covered:**
  - **Order and notifications:** priority order (VIP first); "you're next" sent once per person; call next to a barber with "your turn".
  - **Moving someone:** a reason is required and audited.
  - **Start and finish:** start needs a barber and creates a `queue` booking in service; it can't start twice; finish completes the booking; completing elsewhere closes the entry.
  - **Barbers:** limited to their own chair.
  - **Customers:** join, already joined, the estimate, leave, another customer gets 404.
  - **Refusals:** closed when no barber has room; the feature off gives 403.
  - **Dashboard:** the page and the board on the session; settings save and validate.
  - **Apps:**
    - **Customer:** the rebooking card, snooze and Book now; join, live place and leave; "your turn"; a closed queue; match badges sorted; deep links.
    - **Staff:** a barber's own-chair actions, reception adding a walk-in, a move needing a reason, a live refetch, error with retry.

## 9. Decisions and defaults (ADR-015)

- **Prediction:** the median, last 6 visits, at least 2, between 7 and 120 days.
- **Reminders:** 3 days before; a 30-day cap; quiet hours 21:00–10:00; a 14-day late limit; a 7-day snooze. App customers only (WhatsApp in Phase 11).
- **Match weights:** specialty 25, history 25, preferred 15, rating 15 (neutral below 3 reviews), availability 15, load 5. It suggests; "Any barber" booking order is unchanged.
- **A service's specialty:** a new optional field, or keywords in its name.
- **Estimates** use catalogue durations plus buffers.
- **Walk-ins:** started walk-ins become `queue` bookings; reception walk-ins need a phone; at most 30 waiting.

## 10. Known limits and follow-ups

- **Push and WhatsApp delivery** of reminders and queue notifications: Phase 11 (the events and deep links are ready).
- **The service form** in the dashboard doesn't edit `specialty` yet. Keyword inference covers common names.
- **"Any barber" bookings** still use the Phase 4 order; using the match to assign is a later decision.
- **Kiosk joining** (source `kiosk` exists) has no screen yet.
- **Measured service times** (for better estimates) aren't recorded yet.
- **The Home menu's queue badge** (waiting count) isn't computed yet; the board shows the count.
