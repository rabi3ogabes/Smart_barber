# Phase 9 — AI Hair Studio and recommendations — Report

Status: **DONE, with the real image provider switched off until you add a key.** Every quality gate passes (section 8).

**Items for you:**
- **Q13 (AI image provider) is still open.** I built an OpenAI image-edit adapter as the default. It stays off until `AI_IMAGE_PROVIDER=openai` and `OPENAI_API_KEY` are set on the server. Until then, production answers "AI Studio is unavailable" (503) instead of showing a fake preview. Another provider is one adapter class.
- **Recommendations are rule-based, not an LLM.** Installing the Anthropic PHP SDK (for a Claude text adapter) was not approved in this session, so I didn't add it. The rules version is deterministic, explains itself, and never invents facts. Say if you want the SDK installed.
- **A production bug found and fixed:** Horizon only ran the `default` queue. Notification, payment, webhook and media jobs would never have run once deployed (section 4).
- **Phases 4–9 are not deployed** to the live site.

## 1. Implemented (what a user can now do)

**Customers — the AI Studio tab** (it replaces the "coming soon" placeholder; Home's card now opens it)
- **Add a photo.** A guidance sheet comes first: an oval to frame the head and three tips (face the camera, even light, no hat or sunglasses). Then the camera (front) or the gallery.
  - The photo is private; the card says it is deleted after the salon's retention days (30 by default) or whenever you choose.
  - "Use my last photo" continues with a photo from an earlier visit, while it is still kept.
- **Choose a style.** Chips for the salon's haircuts and beard styles (horizontal carousels), and for length, fade and colour, each with "Keep as is". The button waits until at least one change is chosen.
- **The preview.** "Creating your preview…" shows the photo dimmed, a progress bar and the stage (waiting for a slot → styling your photo → "taking longer than usual").
- **Before / After.** A comparison slider: drag the handle or tap anywhere.
  - "Before" sits on the start side: the right in Arabic, the left in English.
  - Screen readers can move it with increase and decrease actions.
  - Under it: "A preview to help you choose. The real result depends on your hair."
- **What you can do with a preview:**
  - **Book this style:** opens booking with the mapped service and a barber who lists that specialty, straight to choosing a time.
  - **Save** or unsave it.
  - **Share** a watermarked copy through the system share sheet.
  - **Try another** with the same photo.
- **If it fails:** the server's friendly message and a "Try again" button. A new attempt is a new request with a new Idempotency-Key.
- **Saved styles:** a row of thumbnails. Each opens the comparison, with Book and "Remove from saved".
- **Delete my photo:** asks first, then deletes the photo, every preview made from it and its saved styles.
- **Allowance:** "3 of 5 try-ons left today". At zero, or when the salon's monthly quota is used up, a clear message and a disabled button.
- **"Which style suits me?"** Three questions as chips:
  - how much styling time you want;
  - which length you prefer;
  - what look you're after.

  You get a top suggestion and up to two alternatives. Each shows the facts that matched ("Short, like you asked"), the barber it maps to, **Book this style**, and **Try it on my photo**, which opens the studio with that haircut already picked. The result is always labelled "Suggested based on your preferences and the photo provided". With no close match, it says so.
- **A salon without the feature:** the tab says "Not offered at this salon".

**Salon owners and managers — dashboard → AI Hair Studio** (new; feature `ai_studio`, permission `ai_studio.manage`)
- **This month:** try-ons used against the plan's limit, with a bar; failed ones (not counted or billed); ones in progress.
- **Settings:** try-ons per customer per day (1–50), and how many days to keep original photos (1–365).

## 2. Rules, as enforced (ADR-014)

| Rule | Where |
|---|---|
| The original is re-encoded once: EXIF (location, device) removed, orientation applied, ≤ 1024 px. Stored private and PII-flagged, and never modified; the provider gets those bytes | `PhotoPreparer`, `StartSession` |
| Generation never runs in the request; it is queued on `ai` (3 tries, 10 s / 30 s backoff, 120 s timeout) and settles once | `RequestGeneration`, `GenerateHairstyleJob` |
| Limits: per customer per day (setting, 5) and per salon per month (plan limit, 300). Checked under a lock on the customer row; failed previews don't count | `StudioLimits`, `RequestGeneration` |
| Every successful generation is metered for billing (`usage_records` meter `ai_generation`); failures are not | `GenerateHairstyleJob` → `UsageMeter` |
| A fake result is never shown in production (503 `AI_STUDIO_UNAVAILABLE`) | `RequestGeneration` |
| Provider keys live only on the server; the provider sits behind `AiImageProvider` | `AiStudioServiceProvider`, `config/smartbarber.php` |
| Deletion on request (rows now, files by a queued job) and after the retention days (daily `ai-studio:purge`, 01:10) | `DeleteSession`, `PurgeExpiredOriginals`, `PurgeStudioMedia` |
| Images are 10-minute signed URLs; sharing is a watermarked copy, and the stored file stays unmarked | `StudioPresenter`, `Watermark` |
| Recommendations come from the salon's styles and state only facts that matched; always labelled as suggestions (AR/EN) | `Recommender`, `ui.ai.*` |
| Customers see only their own allowance; the salon's monthly volume is not sent | `CustomerStudioController::customerUsage` |
| Tenant-owned rows, and another customer's session or preview is 404 | `BelongsToSalon`, the isolation dataset |

## 3. Files created

| Area | Files |
|---|---|
| Migration | `2026_12_05_000100_create_ai_studio_tables` (`ai_studio_sessions`, `ai_generations`, `ai_saved_styles`, `ai_recommendations`; `haircut_styles.traits` filled for the 12 platform hair styles) |
| AiStudio module (L6) | `Models/{StudioSession, Generation, SavedStyle, Recommendation}`; `Actions/{StartSession, RequestGeneration, DeleteSession, PurgeExpiredOriginals}`; `Jobs/{GenerateHairstyleJob, PurgeStudioMedia}`; `Events/GenerationFinished`; `Providers/{AiStudioServiceProvider, OpenAiImageProvider}`; `Support/{PhotoPreparer, StudioLimits, StyleMapper, Recommender, StudioPresenter, Watermark}`; `Http/Controllers/Api/CustomerStudioController`, `Http/Controllers/Web/StudioSettingsController`; `routes/{api, web}.php` |
| Dashboard | `resources/js/Pages/AiStudio/Settings.vue` |
| sb_api | `models/ai_studio.dart`, `repositories/ai_studio_repository.dart` |
| Customer app | `features/ai_studio/{ai_studio_tab, ai_studio_providers, before_after_slider, style_quiz_screen, studio_labels}.dart` |
| Tests | `tests/Feature/AiStudio/AiStudioTest.php`; customer `test/{ai_studio_test, ai_studio_golden_test}.dart` + 6 goldens |
| Docs | `adr/014-ai-hair-studio.md`, this report |

## 4. Files modified

- **`config/horizon.php` (bug fix):** the supervisor only processed `default`. Now every queue has a worker (`webhooks, payments, notifications, default, media`), plus a separate `supervisor-ai` for `ai` (timeout 150 s; 3 processes in production). `config/queue.php`: Redis `retry_after` 200 s, longer than any job.
- **Core:**
  - `AiImageProvider` gains `name()` and `model()`. The binding moves from `CoreServiceProvider` to the AiStudio provider.
  - `ErrorCode`: 6 codes with AR/EN messages.
  - `config/smartbarber.php` and `.env.example`: `AI_IMAGE_PROVIDER`, `OPENAI_API_KEY`, image model, cost units.
  - `routes/console.php`: `ai-studio:purge`.
  - `Menu`: phase 9 shipped (the AI Hair Studio item appears for salons with the feature).
- **HairHistory:** `HaircutStyle` gains `traits` (length, maintenance, vibe).
- **Customer app:**
  - The placeholder tab is removed; Home's "Try a style on your own photo" card opens the studio.
  - `BookingDraft.bookStyle()`.
  - New route `/ai-studio/suits-me`.
  - 81 ARB strings (2 "coming soon" strings removed).
  - The shell goldens' placeholder child changed.
- **sb_core:** the AI error codes.
- **Tests:** tenant-isolation dataset +4 models (sessions, generations, saved styles, recommendations).
- **lang (dashboard):** 11 keys in each language.

## 5. Migrations

| Table | Purpose |
|---|---|
| `ai_studio_sessions` | customer, original photo (null once purged), status, `delete_after`, when the original was deleted |
| `ai_generations` | session, customer, params (hairstyle, beard, length, fade, colour), hair style, result media, provider, model, cost units, latency, status, attempts, error code and message, finished at |
| `ai_saved_styles` | customer × generation |
| `ai_recommendations` | inputs, outputs (style ids, scores, reasons), provider (`rules`), model |
| `haircut_styles.traits` | length / maintenance / vibe, for matching |

## 6. API endpoints

See `api-map.md` → Phase 9:
- **Customer:** 10 endpoints (overview, options, upload, delete, generate, poll, save/unsave, share, recommend).
- **Dashboard:** 1 page with save.
- **Live:** `ai.generation.finished` on the customer's private channel (ids only); the app also polls every 2 seconds.

## 7. Screens

Goldens (also the screenshots), at 390 × 844:

| Screen | |
|---|---|
| Studio start: allowance, add a photo, privacy note, "Which style suits me?" | [EN](../../apps/customer/test/goldens/ai_studio_start_en.png), [AR](../../apps/customer/test/goldens/ai_studio_start_ar.png) |
| Before / After with Book, Save, Share, Try another ("Before" on the right in Arabic) | [AR](../../apps/customer/test/goldens/ai_studio_result_ar.png), [EN](../../apps/customer/test/goldens/ai_studio_result_en.png) |
| "Which style suits me?" with a labelled suggestion and its reasons | [EN](../../apps/customer/test/goldens/ai_studio_suggestions_en.png), [AR](../../apps/customer/test/goldens/ai_studio_suggestions_ar.png) |

In the goldens, the photos are grey placeholders, because tests don't load network images.

States:
- **Loading:** skeletons for the overview, style options and suggestions; a button spinner while uploading; the generating card.
- **Empty:** no close match; no saved styles (the row is hidden).
- **Error:** error with retry for the overview and options; the failed-preview message with "Try again"; the server's message for a limit or an unreadable photo; "camera isn't available".
- **Validation:** nothing chosen → a hint and a disabled button; all three answers are needed for suggestions; the dashboard's number ranges.
- **No permission:** "Not offered at this salon"; the dashboard page is 403 for barbers and for salons without the feature.
- **Success:** the comparison; "Saved"; "Your photo was deleted".

## 8. Tests and quality gates

| Gate | Result |
|---|---|
| `vendor/bin/pint --test` | passed |
| `phpstan analyse` (Larastan level 6) | **0 errors** |
| `php artisan test` | **360 tests, 2,561 assertions, all passing** (16 new: 12 AI Studio, 4 isolation cases) |
| `npm run lint` (ESLint, RTL, i18n) / `vue-tsc --noEmit` / `npm run build` | passed (89 files, 1,086 keys) / 0 errors / passed |
| `tool/flutter_check.sh --build` | `flutter analyze --fatal-infos` **0 issues** on all 5 members; **127 Flutter tests passing** (16 new); **both APKs build** |

**The tests the prompt asked for:**
- **Limits:**
  - 5 try-ons, then 429 `AI_STUDIO_DAILY_LIMIT`;
  - a failed one gives its slot back;
  - the next day, the salon's monthly limit gives 429 `AI_STUDIO_MONTHLY_LIMIT`, and the overview says the quota is reached without revealing the salon's volume.
- **Job failure and retry:**
  - attempt 1 fails (the queue retries; attempts = 1, still processing), attempt 2 succeeds (attempts = 2);
  - a preview that fails every attempt shows `PROVIDER_ERROR` with the friendly message and no image;
  - a duplicate delivery after it settled changes nothing;
  - only the success is metered.
- **Original untouched:** the stored original's SHA-256 is the same after a generation; the provider received exactly those bytes; the result is a different media row.
- **EXIF stripped and resized:** a JPEG carrying an EXIF segment with a fake GPS marker comes back without it, at a longest side of 1024 px, private and PII-flagged. Too small or not an image → 422.
- **Deletion:**
  - deleting a session hides its previews (404) and saved styles, and queues the purge for exactly its files; the purge removes them;
  - after 31 days, the scheduled purge removes the original, and the session can't make new previews (409).
- **Feature gating:** without `ai_studio`, every endpoint gives 403 `FEATURE_NOT_AVAILABLE`, and the dashboard page is 403.
- **Also covered:**
  - **Recommendations:** the label in both languages, a top pick from the salon's styles with its reasons, the barber mapped by specialty, the stored record, and validation.
  - **Sharing and production:** a watermarked share differs from the stored file; another customer gets 404 on preview and delete; production refuses the fake provider.
  - **Customers:** a first-time customer is linked by phone, not duplicated.
  - **Dashboard:** real monthly counts, settings saved, validation, a barber refused.
  - **Customer app:**
    - the full flow, with idempotency keys on upload and try-on, polling through queued → processing → succeeded, save and share;
    - Book this style (service, barber, time step); a failed preview with retry; the daily limit; a limit message from the server; delete with confirm;
    - the questionnaire, labelled suggestions and Try it on; no close match;
    - the slider measured from the start side in LTR and RTL, and dragging in RTL.

## 9. Decisions and defaults (ADR-014)

- **Image provider: OpenAI image edit (`gpt-image-1`), off until keyed** (Q13 open).
- **Recommendations:** deterministic rules on style traits, not an LLM (the SDK install wasn't approved).
- **Limits:** 5 per customer per day; 300 per salon per month (plan limit, 0 = unlimited); failures don't count.
- **Retention:** originals are kept 30 days, then purged nightly; customers can delete any time.
- **Photos:** at least 320 px, re-encoded at ≤ 1024 px, JPEG quality 88.
- **Signed links:** 10 minutes.
- **The app polls every 2 seconds for up to 5 minutes** (and says when it is slow). The live event is broadcast for later use.
- **Face check:** not done, because the provider has none; the guidance asks for a front-facing photo.

## 10. Known limits and follow-ups

- **A real provider key is needed** before customers can use the studio in production (`AI_IMAGE_PROVIDER=openai`, `OPENAI_API_KEY`). Until then, keep the `ai_studio` feature off, or customers will see "unavailable".
- **An LLM text adapter for recommendations (Claude)** is waiting on approval to install `anthropic-ai/sdk`. If added, it rewrites the wording of the reasons only.
- **Photo analysis for recommendations** (face shape) is not done. The label wording follows the product spec.
- **The customer app doesn't subscribe to the live event yet;** polling covers it.
- **Billing from the `ai_generation` meter** is Phase 14.
- **A dashboard screenshot** of the new settings page was not captured this phase; the page is covered by tests.
