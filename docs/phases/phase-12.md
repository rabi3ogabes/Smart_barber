# Phase 12 — Analytics and AI business assistant — Report

Status: **DONE.** Every quality gate passes (section 8).

**Items for you:**
- **The assistant needs a key to answer in production:**
  - set `AI_TEXT_PROVIDER=anthropic` and `ANTHROPIC_API_KEY` (optional: `AI_ASSISTANT_MODEL`, default `claude-opus-5-5`);
  - run a worker for the `ai` queue (Horizon already has one).
  - Until then, questions get "The assistant isn't available right now". Dashboards and reports work without it.
- **I installed the Anthropic PHP SDK** (`anthropic-ai/sdk` 1.14), as you chose at the start of this phase.
- **Defaults I chose** (ADR-017; settings or plan limits):
  - numbers refresh every 15 minutes;
  - "inactive" means 45 days without a visit;
  - 30 assistant questions per user per day, 500 per salon per month.
- **Commission isn't in the barber table yet.** That module isn't built, so the column says "Coming with commissions" rather than showing a made-up number.
- **Phases 4–12 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Owners, managers and accountants (dashboard home)**
- **Filters:** today, 7 days, 30 days, this month or this year, or custom dates, and a branch, in one row with **Export CSV**.
- **KPI tiles**, each compared with the previous period of the same length ("Up 12.5%", with an arrow and a colour that means good or bad for that metric):
  - **Revenue**, with net after refunds;
  - **Bookings**, with completed;
  - **Chair utilisation** (booked time ÷ working time);
  - **No-show rate** (down is good);
  - **New customers**, with returning and inactive 45+ days;
  - **Membership MRR**, with active members;
  - **Loyalty points issued**, with redeemed and rewards.
- **Three charts:**
  - revenue by day — hover or focus a bar for the exact amount;
  - bookings by status;
  - top services by revenue.
- **When nothing happened in the period**, the page says so: "No activity in this period yet".
- **Reports** (menu → Reports):
  - **the team:** revenue, customers, utilisation, no-show rate and rating per barber;
  - **all services sold:** number sold and revenue;
  - the same filters and export.
- **The CSV** has one row per day: revenue, refunds and tips (with the financial permission), bookings by status, booked and working minutes, customers, utilisation.

**Roles see only their part:**
- **Marketing managers:** operational numbers, no money anywhere. Top services are ranked by number sold, and the export isn't offered.
- **Branch managers:** their branches.
- **Barbers:** their own numbers ("These are your own numbers").
- **Reception:** "Reports aren't part of your role" instead of zeros.

**The business assistant** (✨ in the header, "Ask the assistant" on the dashboard, and a full page)
- **Ask in Arabic or English,** for example "How is revenue this month compared with last month?", "When are we busiest?" or "How many customers haven't been back in 45 days?". Four starter questions are offered.
- **Every answer:**
  - states its period;
  - lists the metrics and dates it used as chips under it;
  - can offer buttons, e.g. "Create a campaign" or "Open reports" — only those the user may use.
- **Suggestions are worded as suggestions** ("Consider a weekday offer…"), with a note under the box: "Suggestions are ideas to consider, not guarantees."
- **Conversations:** a history per user, with continue and delete. "N questions left today."
- **When something goes wrong:** "Looking at your numbers…" while it works; "This is taking longer than usual"; "I couldn't answer that just now" with **Try again**; and the limit messages.

## 2. Rules, as enforced (ADR-017)

| Rule | Where |
|---|---|
| Dashboards, reports, export and assistant read daily aggregates, not raw scans (`busiest_hours` alone reads bookings, at most 92 days) | `KpiQuery`, `ToolRegistry` |
| Aggregates are rebuilt from the ledgers, idempotently, every 15 minutes for yesterday and today; any range can be backfilled | `AggregateDay`, `AggregateRange`, `analytics:aggregate` |
| One set of definitions for revenue, refunds, utilisation, no-shows, new/returning/inactive, loyalty, MRR | `AggregateDay` (doc block), ADR-017 §1 |
| Scope from `analytics.view` (salon / branches / own); money only with `analytics.financial` (absent, not zero); CSV only with `analytics.export` | `AnalyticsView` |
| The model picks tools and parameters from a fixed library; no SQL, no table or salon from the model; branch ids must be the user's | `ToolRegistry` |
| Tools inherit the user's tenancy and permissions; a refused tool returns `not_permitted` | `AnswerQuestion`, `ToolRegistry`, `AnalyticsView::forUser` |
| Every number in an answer must come from a tool result (rounding allowed); one rewrite, then the answer is withheld | `NumberGuard`, `AnswerQuestion` |
| The model is called only in a queued job; production refuses the fake model | `AskAssistant`, `AnswerQuestion` |
| Limits per user per day and salon per month; one answer at a time; usage metered | `AssistantLimits`, `AskAssistant`, `UsageMeter` |
| Conversations are private to their user; tenant isolation | controller checks; `BelongsToSalon` on 3 new models, in the isolation dataset |

## 3. Files created

| Area | Files |
|---|---|
| Migration | `2026_12_08_000100_create_analytics_and_assistant_tables` |
| Analytics module (L7) | `Models/MetricDaily`; `Actions/{AggregateDay, AggregateRange}`; `Support/{DateRange, KpiQuery, AnalyticsView}`; `Http/Controllers/Web/AnalyticsController`; `routes/web.php`; `AnalyticsServiceProvider` |
| Assistant module (L8) | `Models/{AssistantConversation, AssistantMessage}`; `Actions/AskAssistant`; `Jobs/AnswerQuestion`; `Tools/ToolRegistry`; `Support/{NumberGuard, AssistantLimits, AssistantPresenter}`; `Providers/ClaudeTextProvider`; `Http/Controllers/Web/AssistantController`; `routes/web.php`; `AssistantServiceProvider` |
| Core | `Contracts/Ai/AiReply` |
| Lang | `lang/{en,ar}/assistant.php` (fallback answers) |
| Dashboard | `Components/Analytics/{AnalyticsFilters, KpiTile, DailyBars, BarList}.vue` and `types.ts`; `Components/Assistant/{AssistantChat, AssistantDrawer}.vue`; `Pages/Reports/Index.vue`; `Pages/Assistant/Index.vue` |
| Tests | `tests/Feature/Analytics/AnalyticsTest.php`, `tests/Feature/Assistant/AssistantTest.php` |
| Docs | `adr/017-analytics-and-assistant.md`, this report, screenshots in `phase-12/` |

## 4. Files modified

- **Core:**
  - `AiTextProvider` becomes a function-calling contract (system prompt, neutral messages, `AiReply`), and `FakeAiTextProvider` becomes scriptable.
  - `ErrorCode`: 4 assistant codes with AR/EN messages.
  - `Menu`: phase 12 shipped (Reports, AI assistant).
  - `config/smartbarber.php` and `.env.example`: text provider settings.
  - `routes/console.php`: `analytics:aggregate`.
  - `composer.json`: `anthropic-ai/sdk`.
- **Routes:** the dashboard home moved from `Core\Identity` (a placeholder) to the Analytics module.
- **Dashboard:**
  - `Pages/Dashboard.vue` is real.
  - The header gains the assistant button and drawer.
  - 88 lang keys in each language.
- **Tests:** isolation dataset +3 models.
- **Docs:** `erd.md` §16 as built, `modules.md` Analytics and Assistant, `api-map.md` Phase 12.

## 5. Migrations

| Table | Purpose |
|---|---|
| `metrics_daily` | per salon, branch, barber and service per local day: revenue, tips, refunds, items, bookings by status, booked and working minutes, customers served / new / returning, loyalty, members and MRR |
| `assistant_conversations` | a user's conversations (title, language) |
| `assistant_messages` | questions and answers: status, text, the tool calls behind it (server only), metric chips, suggestions, error, provider, model, tokens |

## 6. Endpoints

See `api-map.md` → Phase 12:
- **Analytics:** dashboard, reports and CSV export.
- **Assistant:** 6 endpoints (page, list, show, delete, ask, poll).

## 7. Screens

Screenshots (dev data, 1280 × 860 and 390 × 844):

| Screen | |
|---|---|
| Dashboard home | [EN](phase-12/01-dashboard-en.png), [AR](phase-12/06-dashboard-ar.png), [mobile AR](phase-12/08-dashboard-mobile-ar.png) |
| Reports | [EN](phase-12/03-reports-en.png) |
| Assistant, full page | [EN](phase-12/04-assistant-en.png) |
| Assistant drawer | [AR](phase-12/07-drawer-ar.png) |

States:
- **Loading:** skeletons while a conversation loads; "Looking at your numbers…" while answering.
- **Empty:** "No activity in this period yet"; no team activity; no services; the assistant's welcome with starter questions; no conversations.
- **Error:** an assistant failure with Try again; a conversation that won't load, with Try again; the limit, busy and unavailable messages.
- **Validation:** question length; date range (at most 366 days; a reversed range is swapped).
- **No permission:** reception's home message; money hidden without `analytics.financial`; 403 on reports or export; 404 for another user's conversation.
- **Success:** answers with chips and suggestion buttons.

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **437 tests, 3,328 assertions, all passing** (15 new: 6 analytics, 6 assistant, 3 isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (110 files, 1,487 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **160 Flutter tests passing** (no app changes this phase); **both APKs build** |

**The tests the prompt asked for:**
- **Aggregate correctness against raw data.** A day with three appointments (completed, no-show, cancelled), two sales (one with a product and a tip), one refund, loyalty points and two memberships:
  - The salon row matches sums taken straight from the source tables: revenue 145.00, tips 10.00, refunds 45.00, booked 60 min, available 900 min (two barbers × 7.5 h), 1 new customer, 100 points issued / 50 redeemed, MRR 300 + 1,200 ÷ 12.
  - The branch row equals the salon row; the barber and service rows add up to the sales.
  - Rebuilding writes the same rows.
  - A later visit by the same customer counts as returning.
  - KPIs read from the aggregates: net revenue, utilisation, no-show rate, average sale, comparison, a series with empty days, rankings, a barber's own view, and the inactive count after 46 days.
- **Tool isolation:**
  - Another salon's branch id is refused (`invalid_input`), and revenue is this salon's only.
  - A marketing manager's revenue tool returns `not_permitted`, and top services drop to "number sold" with no money in the output.
  - Barbers can't use the assistant (403); another user's message or conversation is 404.
  - Two salons' aggregates never mix.
  - 3 new isolation cases.
- **No number absent from tool outputs** (fake provider):
  - A correct answer passes, and an independent check confirms every number in it appears in the tool outputs.
  - An invented "35%" triggers one rewrite, which passes.
  - An invented "12,345", repeated in Arabic digits on the rewrite, is withheld ("unverified").
  - Guard unit cases: Arabic digits and separators, rounding allowed, invention refused.
- **Also covered:**
  - limits (daily, monthly), one answer at a time, and the fake refused in production;
  - history continuing a conversation, list and delete;
  - the dashboard by role (owner, marketing manager, barber, receptionist, accountant);
  - the CSV's columns and values;
  - the reports page;
  - the permission matrix with the new routes.

## 9. Decisions and defaults (ADR-017)

- **Aggregates:** daily rows for the salon, branch, barber and service, rebuilt every 15 minutes for yesterday and today.
- **Definitions:**
  - revenue is completed sales without tips; refunds are counted on the day paid back;
  - utilisation is booked ÷ working minutes;
  - no-show rate is no-shows ÷ (bookings − cancelled);
  - new means first completed visit; inactive means 45 days.
- **Permissions:** scope from `analytics.view`; money needs `analytics.financial`; the CSV needs `analytics.export`.
- **Assistant:**
  - 9 data tools plus suggestions; up to 6 tool rounds; one rewrite, then withheld;
  - Claude `claude-opus-5-5` through the official SDK; limits of 30 per user per day and 500 per salon per month.

## 10. Known limits and follow-ups

- **Commission** appears when the commission module is built.
- **Today's numbers** can be up to 15 minutes behind.
- **Backfilled MRR** uses today's membership statuses.
- **The number check** covers figures, not wording; chips and report links let the reader verify.
- **Assistant answers are polled**, not pushed over Reverb, which is simple and reliable.
- **Suggestion links** open the page (e.g. Segments) but don't prefill it yet.
- **Charts** keep time running left to right in both languages, like the date inputs.
