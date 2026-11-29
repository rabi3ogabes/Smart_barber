# ADR-017 — Analytics aggregates and the AI business assistant

Status: Accepted (2026-11-29) · Phase 12 · The defaults below are settings or plan limits. **The assistant needs `AI_TEXT_PROVIDER=anthropic` and `ANTHROPIC_API_KEY` in production**; without them it answers 503 and the dashboards still work.

## Context
Phase 12 gives owners real numbers (a KPI dashboard, reports, a CSV) and an assistant that answers questions about them. Both touch rule 10: numbers come from database queries; AI only explains them. Dashboards must stay fast as data grows, every role must see only what it may, and an assistant that "sounds right" but invents a figure is worse than no assistant.

## Decisions

### 1. Daily aggregates, rebuilt from the ledgers
- **One table, four grains.** `metrics_daily` has a row per salon, branch, barber and service per local day. Dashboards, reports, the CSV and the assistant read it; they never scan bookings or sales for KPIs.
- **Rebuilt, never edited.** `AggregateDay` replaces a salon's day in one transaction, so it is idempotent. `analytics:aggregate` runs every 15 minutes for yesterday and today; `--from/--to` backfills any range.
- **Definitions** (the same everywhere):
  - **Revenue:** line totals of completed sales (services, add-ons, products, memberships), after discounts and including tax, on the day the sale completed. Tips and balance-due lines are excluded.
  - **Refunds:** counted on the day they were paid back (salon and branch rows). **Net revenue** = revenue − refunds. Barber and service rows show gross sales.
  - **Bookings:** by the appointment's start. **Booked minutes** are those of every booking that wasn't cancelled.
  - **Available minutes:** each barber's working time at the branch from the booking engine's own schedule (hours, overrides, breaks, approved time off). **Utilisation** = booked ÷ available.
  - **No-show rate** = no-shows ÷ (bookings − cancelled).
  - **Customers:** a visit is a completed booking. **New** = the first completed booking at the salon; **returning** = everyone else served that day. **Inactive** = served before but not in the last 45 days — a live count, not an aggregate.
  - **Loyalty** (points issued and redeemed, rewards) and **memberships** (active members; MRR = monthly price, quarterly ÷ 3, yearly ÷ 12) are salon rows only, since they don't belong to a branch.
  - **Commission** shows "coming with commissions": the commission module isn't built, and we don't show a made-up figure.
- **Days follow the branch's time zone** (the salon's for salon rows).

### 2. Who sees what
`AnalyticsView` applies the permission matrix to every page, export and assistant tool:
- **`analytics.view` scope:**
  - salon-wide roles: the whole salon;
  - branch managers and inventory managers: their branches;
  - barbers: only their own barber rows.
- **`analytics.financial`:** money (revenue, refunds, tips, average sale, MRR). Without it those keys are **absent, not zero**. For example, top services are ranked by number sold, and the CSV has no money columns.
- **`analytics.export`:** the CSV (owner, general manager, accountant).
- **Roles without `analytics.view`** (reception) see a message on the home page instead of zeros.

### 3. Dashboard home
- **Filters:** a row of range chips (today, 7 days, 30 days, this month, this year), custom dates, a branch selector and Export CSV.
- **Bento tiles:**
  - revenue (with net and refunds), bookings, utilisation, no-show rate, new customers (with returning and inactive), MRR, loyalty;
  - each with its change against the previous period of the same length, shown in words and with an icon (never colour alone);
  - for no-shows, down is good.
- **Three charts:**
  - revenue by day (bookings by day without the financial permission);
  - bookings by status (status colours with labels);
  - top services.
- **Chart style:** single-series, in the accent token, so no categorical palette is needed. Bars are focusable with a tooltip, and a screen-reader table holds the same numbers.
- **Reports page:** the team table (revenue, customers, utilisation, no-show rate, rating) and all services.
- **Empty state:** "No activity in this period yet — numbers refresh every 15 minutes", never invented sample data.

### 4. The assistant: the model chooses, the server computes
- **A fixed tool library** (`ToolRegistry`):
  - `revenue_by_period`, `bookings_summary`, `top_services`, `barber_performance`, `busiest_hours`, `customer_mix`, `inactive_customers`, `loyalty_summary`, `membership_summary`, plus `suggest_action`.
  - Each has a JSON schema with enumerated periods and bounded integers. A branch is a public id that must be one the user can see.
  - Each runs a known `KpiQuery` method. `busiest_hours` alone reads bookings directly, limited to 92 days.
- **The model never writes SQL and never names a table, column or salon.**
- **Tenant and permission checks:**
  - **Tenant:** tools run inside the asking user's tenancy (fail-closed scope).
  - **Permissions:** through `AnalyticsView`, so the assistant inherits the user's permissions. A financial tool without `analytics.financial` returns `not_permitted`, and the model must say so.
  - **Branches:** another salon's branch id is `invalid_input`.
- **Every result carries `metric`, `range` and `branch`.** Money is written out ("QAR 6,000.00") so it can be quoted exactly. These become the **metric chips** under the answer.
- **Suggestions** come from `suggest_action`, with a fixed set of actions mapped to dashboard links (create a campaign, build a segment, offer codes, reports, sales report). They are offered only when the user has that permission and feature. The system prompt asks for suggestions to be worded as suggestions.
- **Queued:**
  - The question is stored and `AnswerQuestion` runs on the `ai` queue (2 tries, 150 s timeout). The page polls every 1.5 s. The model is never called inside a request (rule 9).
  - Up to 6 tool rounds; the last round gets no tools, so it must answer.

### 5. No number without a source
- **The check.** After the model writes, `NumberGuard` reads every number in the answer and checks each against every number in the tool results and in the question:
  - **Scripts:** Western and Arabic-Indic digits, "," or "٬" thousands, "." or "٫" decimals.
  - **Number formats:** numbers inside text such as dates or "QAR 6,000.00" count; minor-unit amounts also count as major units.
- **Rounding passes; invention doesn't.** 33.33 may be written as 33.3 or 33; 34 fails.
- **On a mismatch:**
  1. The model is asked once to rewrite using only tool numbers.
  2. If it still fails, the answer is withheld: the user sees "I couldn't match every figure to your data", with the source chips, and the event is logged.
  3. Refusals and empty answers get their own fallback text.
- **Tests** run this with the scripted fake provider: a good answer, an invented figure fixed on rewrite, and an invented figure (also in Arabic digits) withheld.

### 6. Provider
- **Interface.** `AiTextProvider` now carries the system prompt and provider-neutral messages: user, assistant (with `tool_calls` and the provider's `raw` content), and tool results. Its replies are `AiReply` objects (text, tool calls, raw, tokens, stop reason).
- **Claude adapter.** `ClaudeTextProvider` uses the official Anthropic PHP SDK (`anthropic-ai/sdk`, installed with the user's approval this phase):
  - model `claude-opus-5-5` by default (`AI_ASSISTANT_MODEL`), 4,000 max tokens;
  - the system prompt is cached;
  - within one answer the model's own content, thinking included, is passed back unchanged.
- **Binding.** The adapter is bound only when `AI_TEXT_PROVIDER=anthropic` and a key is set. In production, the fake gives 503 `ASSISTANT_UNAVAILABLE`.
- **What the model sees.** Customer names and phone numbers never reach it: tools return counts and service and barber names only.

### 7. History, limits and cost
- **History.** Conversations and messages are tenant-owned and private to their user (another user's ids are 404), and the user can delete them. Earlier turns go back to the model as plain text only (the last 9 messages).
- **Limits:**
  - 30 questions per user per day (`assistant.daily_per_user`);
  - 500 per salon per month (plan limit `assistant.questions_per_month`; 0 = unlimited);
  - one answer at a time per conversation (409 `ASSISTANT_BUSY`);
  - `throttle:20,1` on asking.
- **Metering.** Each answered question writes a `usage_records` row (`assistant_question`) for billing in Phase 14.

## Consequences
- \+ Dashboards stay fast and every screen agrees, because they share one query layer and one set of definitions.
- \+ The assistant can only see what its user can see, and can't show a figure that doesn't come from the database.
- \+ Changing model or provider is a config change.
- − Today's numbers can lag by up to 15 minutes.
- − Membership MRR for backfilled past days uses today's membership statuses.
- − The guard checks numbers, not wording: a correct number in a wrong sentence still passes. Metric chips and links to the reports let the reader check.
- − Answers need a queue worker and an API key. Without them the assistant is unavailable; analytics are not affected.
