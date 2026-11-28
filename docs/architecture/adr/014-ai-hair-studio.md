# ADR-014 — AI Hair Studio: providers, privacy, limits and recommendations

Status: Accepted (2026-11-28) · Phase 9 · **The image provider (Q13) is still open.** The defaults below are marked as such, and switching provider is a config change.

## Context
Phase 9 lets a customer try a haircut on their own photo, compare it with the original, and book it. That puts a person's face on our servers and an external AI service in the loop. So privacy, cost limits and honest wording come first, and the provider must be replaceable.

## Decisions

### 1. Providers sit behind interfaces, and keys stay on the server
- **Image generation.** `Core\Contracts\AiImageProvider::generateHairstyle(originalImage, params)` returns the image bytes, its type and cost units. It also gives `name()` and `model()`, which are recorded on each generation.
  - **`FakeAiImageProvider`** for development and tests.
  - **`OpenAiImageProvider`** (image edit, model `gpt-image-1` by default), chosen by `AI_IMAGE_PROVIDER=openai` with `OPENAI_API_KEY` set. *Default — Q13 is open; another adapter is one class plus one config line.* The prompt asks it to keep the same person, face, skin and background, and to change only the hair and beard.
  - The binding is in `AiStudioServiceProvider`. With no real provider configured, the fake is bound.
- **Never a fake result in production.** `RequestGeneration` refuses with 503 `AI_STUDIO_UNAVAILABLE` when the fake is bound in production. A customer never sees a made-up preview presented as real.
- **Text (recommendations).** The `AiTextProvider` contract exists, but Phase 9 does not call it. See section 5.

### 2. Generation is queued and observable
- **The request.** `POST …/generations` checks the limits, stores a `queued` generation and answers 202. The request never calls the provider (rule 9).
- **The job.** `GenerateHairstyleJob` runs on the new `ai` queue: 3 tries, backoff 10 s then 30 s, timeout 120 s.
  - **Each attempt:** marks the generation `processing` and counts the attempt.
  - **On success:** stores the result as private PII media, records provider, model, cost units and latency, then marks it `succeeded`.
  - **After the last attempt:** `failed()` marks it `failed` with `PROVIDER_ERROR`. The customer sees a friendly message; the provider's text stays in the log.
  - **Duplicates:** a second delivery of a job that has already settled does nothing.
- **Live and polled.** `GenerationFinished` is broadcast as `ai.generation.finished` on the customer's private channel, carrying ids only. The app polls every 2 seconds regardless, so the screen works without the socket.
- **Horizon fix (found here).** The production supervisor only processed the `default` queue, so `notifications`, `payments`, `webhooks` and `media` jobs would never have run. Every queue now has a worker, and `ai` has its own supervisor (timeout 150 s). Redis `retry_after` is 200 s, longer than any job timeout.

### 3. Privacy
- **The original is prepared once and never changed.**
  - The upload is re-encoded with GD: EXIF orientation applied, then all metadata dropped (location, device), the longest side capped at 1024 px, JPEG quality 88.
  - Photos smaller than 320 px, or that are not images, are refused (422 `AI_PHOTO_INVALID`).
  - The original is stored once as private media flagged `contains_pii`. The provider receives those bytes; results are stored as new media.
- **Face check.** Not done: the configured provider has no face-detection endpoint. The guidance overlay asks for a front-facing photo. *Add the check when a provider offers it.*
- **Signed links only.** Images reach the app as 10-minute signed URLs. Sharing returns a watermarked copy; the stored result is never marked or made public.
- **Deleting.**
  - **On request:** "Delete my photo" removes the session, its previews and its saved styles straight away. The files are deleted by the queued `PurgeStudioMedia` job (storage is an external call).
  - **Automatically:** originals are purged after `ai_studio.original_retention_days` (salon setting, *default 30*) by the daily `ai-studio:purge`. An expired session can't make new previews (409 `AI_SESSION_EXPIRED`).
- **Isolation.** Sessions, generations, saved styles and recommendations are tenant-owned (`salon_id`, fail-closed scope, in the isolation dataset). The customer comes from the signed-in account; another customer's ids are 404.

### 4. Limits and usage
- **Per customer per day:** `ai_studio.daily_per_customer` (salon setting, *default 5*), counted in the salon's time zone.
- **Per salon per month:** the plan's `ai_studio` feature limit `generations_per_month` (*default 300*; 0 = unlimited).
- **Failed previews don't count** against either limit, and are not billed.
- **Concurrent taps:** the check runs under a lock on the customer row, so two taps can't both take the last slot.
- **When the limit is reached:** a graceful 429 (`AI_STUDIO_DAILY_LIMIT` or `AI_STUDIO_MONTHLY_LIMIT`). The app shows how many try-ons are left and disables the button at zero.
- **What the customer sees.** The salon's monthly volume is business data, so the app only learns whether the salon's quota is reached.
- **The salon's settings page** (dashboard → AI Hair Studio, `ai_studio.manage`) edits the daily limit (1–50) and the retention days (1–365), and shows this month's real counts against the plan limit.
- **Billing.** Each successful generation writes `usage_records` meter `ai_generation` (quantity 1, with the generation as source). Phase 14 bills from this append-only ledger; cost units are also kept on the generation.

### 5. Recommendations are rule-based, explainable and labelled
- **Matching.** "Which style suits me?" scores the salon's own active hair styles on three new `haircut_styles.traits` (length, maintenance, vibe), filled for the 12 platform hair styles.
  - **Scores:** length 3; maintenance 2, or 1 when one step away; vibe 2; a favourite +1; a style worn before +1.
  - **Result:** styles scoring 3 or more; a top pick plus up to 2 alternatives.
- **Reasons are facts that matched**, in AR and EN (e.g. "Short, like you asked"). Nothing is invented (rule 10).
- **Always labelled.** Every response carries "Suggested based on your preferences and the photo provided" / «مقترحة بناءً على تفضيلاتك والصورة المرسلة».
- **No close match** says so, rather than forcing a pick.
- **Booking mapping.**
  - **Service:** the style's own service if set, else the first active bookable "hair" (or "beard") service.
  - **Barber:** a bookable barber whose specialties include the style's category (fade → `fade`, crop/classic → `classic_cut`, textured → `styling`, long → `long_hair`, beard → `beard`).
  - **"Book this style"** pre-fills the booking with these; the server still quotes and checks the slot.
- **Kept for audit.** Each recommendation is stored (`ai_recommendations`, provider `rules`).
- *Default — an LLM text adapter (Claude) was planned. Installing the Anthropic PHP SDK was not approved in this session, so the deterministic recommender ships. It is cheaper, instant and fully explainable. A text provider can later rewrite the reasons only, never the facts or the numbers.*

### 6. In the app
- **Flow.** Add a photo (guidance first: an oval to frame the head and three tips; camera or gallery) → pick hair, beard, length, fade and colour as chips → "Creating your preview…" (queued / processing / taking longer) → Before / After.
- **The slider.** "Before" is on the start side, so it sits on the right in Arabic. Drag or tap anywhere; screen readers get increase and decrease actions.
- **Actions:** Book this style, Save, Share (the server's watermarked copy) and Try another.
- **Saved styles** open in the same comparison, with Book and Remove.
- **Retries.** Uploads and try-ons send an Idempotency-Key, reused when the same request is retried (rule 6).
- **Labels.** Every preview says it is a preview: "A preview to help you choose. The real result depends on your hair."

## Consequences
- \+ A customer's face is kept for the shortest useful time, never public, and deleted on request.
- \+ Costs are capped per customer and per salon, and every successful generation is metered for billing.
- \+ Changing the image provider doesn't touch the app, the jobs or the tests.
- − Previews in production need a real provider key (`AI_IMAGE_PROVIDER`, `OPENAI_API_KEY`). Until then, the studio answers 503 and the salon can keep the feature off.
- − Recommendations don't analyse the photo yet. The label's wording is fixed by the product spec.
