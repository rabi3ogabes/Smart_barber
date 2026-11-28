# ADR-015 — Smart rebooking, barber matching and the walk-in queue

Status: Accepted (2026-11-28) · Phase 10 · The defaults below are settings, so a salon can change them without a release.

## Context
Phase 10 adds three "smart" features:
- a reminder near the date a customer usually comes back;
- a suggested barber for a booking;
- a live line for walk-ins.

All three touch trust: what we tell customers must be true, nudges must not become spam, and the queue must never double-book a chair. Every number comes from the database (rule 10). Nothing is presented as a scientific prediction.

## Decisions

### 1. Rebooking: when do we expect them back?
- **The usual gap.** Each night (`smart:insights`, 02:10), each customer gets the median gap between their last completed visits.
  - It uses up to 6 visits on different days, and needs at least 2.
  - The median, not the mean, so one holiday doesn't throw it.
  - Gaps under 7 days or over 120 days aren't used; there is no guess then.
- **Stored per customer.** `customer_insights` holds the usual gap, the last visit and the expected date. Customers who no longer have a usable prediction lose theirs.
- **One reminder.** It is sent `offset_days` before the expected date (default 3), by an hourly job (`smart:rebooking-reminders`, at :15). It is sent only when every rule below holds:
  - **Timing:** not during quiet hours (salon-local, default 21:00–10:00), and not after the date has passed by more than `late_days` (default 14).
  - **The customer:** has the app with "Reminders" on in their notification preferences, and doesn't already have a booking coming.
  - **Frequency:** one per expected date, and at most one every `cap_days` (default 30) — even if the prediction moves.
- **"Remind me later"** snoozes it for 7 days (setting; 3/7/14/30 allowed). One more reminder follows when the snooze ends. The 30-day cap doesn't block it, because the customer asked for it.
- **What we record.** `rebooking_reminders` keeps what was sent and what followed:
  - `booked`: a booking made within 30 days, linked;
  - `snoozed`;
  - `ignored`: no action after 14 days.

  The salon's settings page shows the last 30 days' counts.
- **Delivery.** It goes through `NotificationChannel` with the deep link `smartbarber://rebook`. In the app, it opens "Time for a fresh cut?" with "Same as last time" and its free times.
  - *Until Phase 11, the channel is the log stub. The reminders are decided, recorded and tested, but no push leaves the server yet.*
- **Customers without the app** don't get rebooking reminders. They have no notification preferences to respect. *Default — WhatsApp with consent arrives with Phase 11.*

### 2. Barber matching: a transparent weighted score
- **How the score works.** `MatchScorer` (pure, unit-tested) gives the weighted average of six facts, each from 0 to 1, as a whole number from 0 to 100.
  - Facts that don't apply are left out instead of counted as zero. For example, a new customer has no history.
  - The reasons shown are the facts that contributed most, and only true ones (value ≥ 0.5).
- **The six facts.** Default weights add up to 100; they are salon settings (`smart.matching.weights`).

  | Fact | Weight | 1.0 means |
  |---|---|---|
  | Specialty | 25 | the barber lists every specialty the services need (and the customer's last style's) |
  | Past visits together | 25 | 4 or more completed visits with this barber |
  | Preferred barber | 15 | the customer's preferred barber |
  | Rating | 15 | 5★ from 3 or more published reviews (fewer reviews: neutral 0.5) |
  | Free soonest | 15 | the earliest free time any barber has in the window (later times score less, never below 0.5) |
  | Lighter day | 5 | the fewest booked minutes on that day among the eligible barbers |

- **Where a service's specialty comes from.** A new nullable `services.specialty` column. Without it, a keyword in the service's English name ("fade", "beard", "shave"…) is used.
- **Reasons** are short facts in AR and EN: "Specialises in Fades", "You've visited 4 times", "Free Sunday at 10:00", "Rated 4.8 by 10 clients".
- **How it is shown.** The app labels it "82% match" or "Best match · 82%", with the note "a guide, not a guarantee". It is never described as scientific.
- **"Any barber" booking order** is unchanged (ADR-004). Matching suggests; it doesn't assign. *Default — automatic assignment by match can follow once salons have tuned the weights.*

### 3. The walk-in queue
- **One line per branch** (`queue_entries`).
  - **Order:** priority first (has an appointment, then VIP, then normal), then position.
  - **Statuses:** waiting → called → in the chair → done, or left.
- **The estimate.** The server places the line, in order, into the gaps left in each barber's remaining working time today:
  - **Busy time:** active bookings, and called-but-not-started walk-ins.
  - **Duration:** the services' catalogue duration plus buffers.
  - **Which barber:** the assigned barber, else the preferred one, else whichever eligible barber is free first.
  - **No gap today:** no estimate, and the app says so.
  - **When it reruns:** on every queue action and whenever the branch's bookings change (the `BookingChanged` listener).
  - *Default — catalogue durations, not measured averages. Actual service times aren't recorded yet.*
- **Live updates.**
  - **Board:** `queue.changed` on the branch channel (dashboard and staff app).
  - **Customer:** `queue.updated` on their private channel (the customer app now has a Reverb client).
  - Ids only; screens refetch, with a 30-second poll as a fallback.
- **Notifications.** "You're next" is sent once, when someone reaches the front. "It's your turn — go to Yousef" is sent when they are called.
- **Starting a walk-in creates a normal booking** (source `queue`) from now, with the assigned barber, through `CreateBooking`. The chair is blocked by the same locking engine (ADR-004), and the till, history and revenue work as for any visit.
  - **Order of operations:** the booking is made outside the queue's branch lock, because the booking engine needs its own transaction.
  - **Races:** if the entry moved meanwhile, the new booking is cancelled again.
  - **Elsewhere:** completing or cancelling the booking in the staff app or dashboard closes the queue entry too.
- **Concurrency.** Every queue change locks the branch row, so two receptionists can't call the same person.
- **Limits.**
  - **Full:** `smart.queue.max_waiting` (default 30) gives 409 `QUEUE_FULL`.
  - **Closed:** no barber has room for these services today → 409 `QUEUE_CLOSED`.
  - **Once:** a customer can be in one line at a time (409 `QUEUE_ALREADY_JOINED`).
- **Who may do what.**
  - **Everyone:** `queue.view` (managers and reception in their branches; barbers in theirs) shows the board.
  - **Barbers** (`queue.manage` "own") call people to their own chair, and start or finish their own walk-ins.
  - **Managers and reception** add walk-ins, call to any barber, assign, mark as left, and move people.
  - Refusals are 404.
- **Moving someone needs a reason** (3–190 characters). It is stored on the entry, written to the audit log, and shown on the board. Moving ahead of someone also takes their priority, so the order really changes.
- **Reception walk-ins need a name and a phone.** A customer record is found or created by phone, so the booking, history and "you're next" work. *Default — anonymous name-only walk-ins were the alternative.*

## Consequences
- \+ Reminders are rare, polite and measurable. Customers control them (preferences, snooze).
- \+ The match explains itself, and salons can tune it.
- \+ Walk-ins and appointments share one source of truth for the chair, so the queue can't double-book.
- − No push leaves the server until Phase 11 binds the real notification service.
- − Estimates use catalogue durations; they improve when actual service times are recorded.
