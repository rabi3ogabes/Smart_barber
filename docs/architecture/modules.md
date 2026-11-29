# Module map

Status: **Accepted (Phase 0, 2026-11-27)**. Modules live in `backend/app/Modules/{Name}`. The dependency graph below is acyclic. A module may call another module's **public Actions, Contracts and read-only query services**, and may listen to its **Events**. It never touches another module's Models directly for writes.

## Dependency layers

A module may depend only on modules in **lower** layers. Same-layer modules do not depend on each other.

| Layer | Modules |
|---|---|
| L0 | **Core** |
| L1 | **Salon**, **Payment** |
| L2 | **Staff**, **Customer** |
| L3 | **Catalog** |
| L4 | **Booking**, **Inventory** |
| L5 | **Pos**, **HairHistory** |
| L6 | **Loyalty**, **Membership**, **Commission**, **AiStudio**, **Smart** |
| L7 | **Notification**, **Analytics** |
| L8 | **Marketing**, **Assistant**, **Billing** |
| L9 | **Admin** |

```mermaid
flowchart BT
  Core
  Salon --> Core
  Payment --> Core
  Staff --> Salon
  Customer --> Salon
  Catalog --> Staff
  Booking --> Catalog
  Booking --> Customer
  Inventory --> Salon
  Pos --> Booking
  Pos --> Inventory
  Pos --> Payment
  HairHistory --> Booking
  Loyalty --> Pos
  Membership --> Pos
  Commission --> Pos
  AiStudio --> HairHistory
  Smart --> HairHistory
  Notification --> Smart
  Notification --> Loyalty
  Notification --> Membership
  Analytics --> Commission
  Analytics --> Loyalty
  Marketing --> Notification
  Assistant --> Analytics
  Billing --> Core
  Admin --> Billing
```

(Arrows mean "depends on". Only the edges that define each module's layer are drawn; transitive dependencies are allowed.)

### How the two upward needs are solved without cycles

1. **Prices need loyalty, membership and offer-code discounts.** `Catalog` owns `PricingService` and declares the contract `Catalog\Contracts\PriceAdjuster` (`adjust(Quote): Quote` and `commit(Quote, Transaction)`). Loyalty, Membership and Marketing register adjusters in their ServiceProviders. Booking and Pos call only `PricingService`, so they never import Loyalty or Membership.
2. **Lower modules need to send notifications** (e.g. Booking reminders in Phase 4). `Core\Contracts\NotificationChannel` is a thin contract. Phase 4 binds a log stub; Phase 11 binds the real `NotificationService`. Lower modules also emit Events that Notification listens to.

Usage metering follows the same idea: `Core\Contracts\UsageMeter::record(salon, meter, qty, source)` writes `usage_records`. AiStudio and Notification call it; Billing reads it.

---

## Modules

### Core (L0)
**Responsibility:** tenancy (`CurrentSalon`, `ResolveSalon`, `BelongsToSalon`, and the tenant-root models `Salon`, `Branch`, `SalonMembership` plus the `CreateSalon`/`AddMember` actions — they live in Core because tenancy needs them; changed in Phase 1a), Money, ULIDs, API envelope + exception → error-code mapper, Idempotency middleware, Audit (`Auditable` trait, `audit_logs`), Settings, Features (`Feature::enabled()`), Media/StorageService, devices, OTP, provider contracts (`SmsProvider`, `PushProvider`, `WhatsAppProvider`, `AiImageProvider`, `AiTextProvider`, `StorageService`, `OtpProvider`, `NotificationChannel`, `UsageMeter`) and their fakes, auth for users, customer accounts and platform admins.
**Public actions:** `IssueOtp`, `VerifyOtp`, `IssueStaffToken`, `IssueCustomerToken`, `RegisterDevice`, `RecordAudit`, `StoreMedia`.
**Emits:** `UserLoggedIn`, `CustomerAccountCreated`, `CustomerAccountDeletionRequested`.
**Listens:** none.
**Depends on:** none.

### Salon (L1)
**Responsibility:** salon profile and booking policy, branch management, opening hours, closures, salon and branch settings UI (on top of the Core `Salon`/`Branch` models).
**Public actions:** `UpdateSalonProfile`, `CreateBranch`, `UpdateBranch`, `DeactivateBranch`, `SetOpeningHours`, `AddClosure`.
**Read services:** `BranchCalendar::openIntervals(branch, dateRange)`.
**Emits:** `SalonCreated`, `BranchCreated`, `BranchUpdated`.
**Depends on:** Core.
**As built (Phase 2):** actions `UpdateSalonProfile`, `UploadSalonImage`, `SaveBranch` (create and update), `SetOpeningHours`, `DeactivateBranch`; closures are added and removed in `BranchController`. Opening hours are read inside `ScheduleService` (no separate `BranchCalendar` yet; it arrives with slots in Phase 4 if needed). Changes are recorded through the `Auditable` trait and `AuditLogger` instead of domain events. `WeekRanges` validates and normalises weekly range input for both modules.

### Payment (L1)
**Responsibility:** payment methods, the `payments` ledger, `PaymentGateway` contract + FakeGateway + one real adapter, webhook intake and processing, refunds as reversal rows.
**Public actions:** `RecordPayment`, `CapturePayment`, `RefundPayment`, `ProcessGatewayWebhook` (job).
**Emits:** `PaymentSucceeded`, `PaymentFailed`, `PaymentRefunded`.
**Depends on:** Core. It knows payables only as a morph and never imports Pos.
**As built (Phase 6):**
- **Models:** `PaymentMethod` (per salon; defaults created on first use by `PaymentMethods::for`), `Payment` (append-only; only pending → final may change) and `GatewayWebhookEvent`.
- **Actions:** `RecordPayment` (counter methods, cash change), `StartOnlinePayment` (pending payment + hosted checkout), `SettlePayment` (idempotent pending → final), `RefundPayment` (a new negative row; online refunds queued as `SendGatewayRefund`).
- **Webhooks:** `GatewayWebhookController` → `ProcessGatewayWebhook` on the `webhooks` queue.
- **Gateways:** `FakePaymentGateway` and `TapGateway` (ADR-011).
- **Events:** `PaymentSucceeded`, `PaymentFailed`, `PaymentRefunded` (after commit).

### Staff (L2)
**Responsibility:** invitations, memberships and role assignment UI, barber profiles, barber-branch assignment, working hours, breaks, overrides, time off.
**Public actions:** `InviteStaff`, `AcceptInvitation`, `AssignRoles`, `AssignBranches`, `DeactivateStaff`, `UpsertBarberProfile`, `SetWorkingHours`, `RequestTimeOff`, `DecideTimeOff`.
**Read services:** `ScheduleService::workingIntervals(barber, branch, dateRange)` (combines branch hours, closures, barber hours, breaks, overrides and approved time off).
**Emits:** `StaffInvited`, `StaffJoined`, `RolesChanged` (audited), `TimeOffRequested`, `TimeOffDecided`.
**Depends on:** Salon, Core.
**As built (Phase 2):** actions `InviteStaff` (+ `resend`), `AcceptInvitation`, `UpdateMemberAccess` (roles and branches together, audited as `membership.access_changed`), `ChangeMemberStatus` (deactivate or reactivate), `UpdateBarberProfile`, `SetWeeklySchedule`, `RequestTimeOff`, `DecideTimeOff` (+ `cancel`). Core's `MemberAccessChanged` event drives the `SyncBarberProfile` listener, which creates, restores or pauses the barber profile when the barber role is given or removed. Invitations, joins and time-off decisions are audited; `StaffJoined`/`TimeOff*` events are not emitted yet because no listener needs them before notifications (Phase 11).

### Customer (L2)
**Responsibility:** salon-scoped customer profiles, linking to `customer_accounts`, search, merge, anonymisation on deletion, cached visit stats.
**Public actions:** `FindOrCreateCustomer` (by phone), `UpdateCustomer`, `LinkCustomerAccount`, `AnonymiseCustomer`, `MergeCustomers`.
**Listens:** `CustomerAccountDeletionRequested` (anonymises in every salon after the retention check).
**Emits:** `CustomerCreated`.
**Depends on:** Salon, Core.
**As built (Phase 4, minimal):** `Customer` (one per salon and phone, optional account link), `FindOrCreateCustomer` (race-safe on the unique phone), `CustomerSearch`, and the append-only `customer_dues` ledger (no-show fees now; settled at the POS in Phase 6). The full CRM (profiles page, notes, merge, export) is a later phase. **Phase 5:** `AnonymiseCustomer` (spec-review item 12) and the listener `AnonymiseAccountProfiles`. The event named `CustomerAccountDeletionRequested` above is built as Core's `CustomerAccountErasing`. The action emits `CustomerAnonymising` before it erases a profile, so higher modules can clear what they own.

### Catalog (L3)
**Responsibility:** categories, services, add-ons, bundles, branch and barber overrides, **PricingService** (the only place prices are computed), and the `PriceAdjuster` contract.
**Public actions:** `CreateService`, `UpdateService` (audits price changes), `SetBranchPricing`, `AssignBarberServices`, `ReorderCategories`.
**Read services:** `PricingService::quote(services, addons, barber, branch, customer, adjusters…)`, `CatalogQuery::forBranch()`, `EligibleBarbers::for(services, branch)`.
**Emits:** `ServicePriceChanged`.
**Depends on:** Staff, Salon, Core.
**As built (Phase 3):** `PricingService::quote(branch, services, addons, barber, customer, bundles)` returns a `Quote` of `QuoteLine`s (unit price + its source, duration, tax, total) and runs every tagged `PriceAdjuster` (`PriceAdjuster::TAG`); `branchPrices()` and `servicePriceAt()` serve catalog listings. Actions: `SaveCategory`, `ReorderCategories`, `DeleteCategory`, `SaveService`, `SetBranchPricing`, `AssignBarberServices`, `SaveAddon`, `SaveBundle`, `UploadServiceImage`. Every price change is audited as `catalog.price_changed` (scope base, branch, barber, addon or bundle; old/new minor units) and emits `ServicePriceChanged`. `CatalogQuery`/`EligibleBarbers` are not separate classes yet: the public catalog controller and the pricing rules cover them until Booking (Phase 4) needs them.

### Booking (L4)
**Responsibility:** the bookings lifecycle, the status machine, AvailabilityService, the locking create/reschedule path, the calendar broadcast, reminder scheduling, reviews.
**Public actions:** `CreateBooking`, `RescheduleBooking`, `CancelBooking`, `ConfirmBooking`, `MarkArrived`, `StartService`, `CompleteBooking`, `MarkNoShow`, `SubmitReview`.
**Read services:** `AvailabilityService::slots(branch, services, barber|any, date)`.
**Emits:** `BookingCreated`, `BookingConfirmed`, `BookingRescheduled`, `BookingCancelled`, `BookingArrived`, `BookingStarted`, `BookingCompleted`, `BookingNoShow`, `ReviewSubmitted`.
**Listens:** none (it is a source of truth, not a reactor).
**Depends on:** Catalog, Customer, Staff, Salon, Core.
**As built (Phase 4):** `CreateBooking`, `RescheduleBooking`, `CancelBooking` and `ChangeBookingStatus` (confirm, markArrived, startService, complete, markNoShow — the prompt's named actions) on a shared `BookingWriter` (READ COMMITTED transaction, `SELECT … FOR UPDATE` on barbers in ascending id order, hours + overlap re-check) and `TransitionBooking` (row lock, allowed transitions only). `AvailabilityService::slots()` and `nextFree()`; `EligibleBarbers::for()` (the "any" order). Events after commit: `BookingCreated/Confirmed/Cancelled/Rescheduled/Completed` and the broadcast `BookingChanged`. `SendBookingReminder` jobs at 24 h and 2 h through `NotificationChannel`. **Phase 5:**
- **Reviews:** `BookingReview` (one per completed booking; published or hidden), `SubmitReview`, `ModerateReview` (audited), `BarberRating` (the cached `barbers.rating_avg/count`, always recomputed from published reviews) and `BookingReviewPolicy` (`review.moderate`).
- **Customer app:** `CustomerHomeController` (`/customer/salons`, `/customer/home`) and `BookingCalendar` (`.ics`). `CustomerBookings` resolves a booking only through the account's own profiles.
- **Erasure:** the listener `ClearAnonymisedCustomerBookings` (on `CustomerAnonymising`) cancels upcoming bookings and clears booking notes and review comments.

### Inventory (L4) — as built in Phase 13 (ADR-018)
**Responsibility:** products (Phase 6) and stock: the append-only movement ledger per branch, its `branch_stock` cache, suppliers, purchase orders, stocktakes, low-stock thresholds, barcode lookup.
**Public actions:** `StockLedger::move` (the only writer of stock), `StockOperations` (adjust, use in service, transfer, threshold), `PurchaseOrders`, `Stocktakes`; support `InventoryScope`.
**Emits:** notification `inventory.low_stock` through `NotificationChannel`.
**Depends on:** Staff (branches), Core.

### Pos (L5)
**Responsibility:** POS orders, items, discounts, checkout, invoices and credit notes, invoice numbering, cash shifts, daily sales reports.
**Public actions:** `OpenOrderFromBooking`, `AddOrderItem`, `ApplyDiscount`, `CompletePosOrder` (prices via PricingService, then RecordPayment, RecordStockMovement and IssueInvoice in one transaction), `RefundOrderItems` (reversal payments + credit note), `VoidDraftOrder`, `OpenShift`, `CloseShift`.
**Emits:** `PosOrderCompleted`, `PosOrderRefunded`, `InvoiceIssued`.
**Listens:** `PaymentSucceeded` (online payments for an order).
**Depends on:** Booking, Inventory, Payment, Catalog, Customer.
**As built (Phase 6):**
- **Actions:**
  - `OpenOrder` (blank or from a booking's price snapshot) and `AddOrderItem` (server prices).
  - `EditDraft` (remove or update a line, set the customer, remove a discount, void).
  - `ApplyDiscount` (threshold and approver) and `CompletePosOrder` (split payments, shift, dues settlement, booking completion, invoice; one transaction).
  - `CreatePaymentLink` and `RefundOrderItems` (per-unit shares, reversal payments, credit note).
  - `CashShifts` (open, paid in/out, close) and `SendInvoice`.
- **Support:** `OrderCalculator` (the only place POS totals are computed, on `Catalog\Pricing\TaxMath`), `InvoiceNumbers` (locked, gapless), `Documents` (snapshots), `InvoiceRenderer` (A4 / 80 mm, HTML / PDF), `ShiftReport`, `SalesReport`, `PosAccess` and `OrderPresenter`.
- **Listener:** `CompleteWhenPaidOnline` (on `PaymentSucceeded`).
- **Events:** `PosOrderCompleted`, `PosOrderRefunded`. `InvoiceIssued` is not emitted yet; nothing listens until Notification (Phase 11).

### HairHistory (L5) — as built in Phase 8 (ADR-013)
**Responsibility:** haircut styles (salon + platform defaults via `BelongsToSalonOrPlatform`), one visit record per booking, consented private photos, the append-only photo-consent ledger per salon, favourite styles, the staff customer card and "Same as last time" (with suggested slots).
**Public actions:** `RecordHairHistory`, `AddHistoryPhoto`, `RecordPhotoConsent` (a revoke purges photos via the queued `PurgeCustomerPhotos`), `ToggleFavouriteStyle`, `SameAsLastTime`; support `HairAccess`, `CustomerCard`, `HistoryPresenter`.
**Listens:** nothing — the barber records the visit from the staff app after completing it (the capture sheet opens on "Complete").
**Depends on:** Booking (`LastVisit`, availability), Catalog, Customer, Staff, Core (`StorageService`).

### Loyalty (L6) — as built in Phase 7 (ADR-012)
**Responsibility:** programs (punch card, points), the append-only ledger and cached accounts, rewards, FIFO expiry, and a read-only `PriceAdjuster` that shows a ready reward in booking quotes.
**Public actions:** `EarnForOrder`, `ReverseForRefund`, `RedeemAtPos::points / ::reward`, `ReleaseRedemption`, `AdjustBalance`, `SaveProgram`, `ExpireLoyalty` (scheduled `loyalty:expire`).
**Listens:** `PaymentSucceeded` and `PosOrderCompleted` → earn (idempotent); `PosOrderRefunded` → reverse; `PosDiscountRemoved`, `PosOrderVoided` → give back; `PosOrderOpened` → apply the quoted reward.
**Emits:** `LoyaltyRewardReady` (`LoyaltyPointsExpiring` arrives with notifications, Phase 11).
**Depends on:** Pos, Payment, Catalog, Customer.

### Membership (L6) — as built in Phase 7 (ADR-012)
**Responsibility:** plans, customer memberships, the usage ledger, term charges, pause and cancel, renewals, and a read-only `PriceAdjuster` that shows cover in booking quotes. Usage is checked and recorded at checkout, inside the POS transaction.
**Public actions:** `SavePlan`, `SellAtPos::plan / ::renewal`, `FulfilMembershipSale`, `ApplyMembership`, `ReleaseUsage`, `ManageMembership::pause / ::resume / ::cancel`, `RunRenewals` (scheduled `memberships:run`), job `ChargeRenewal`.
**Listens:** `PosOrderCompleting` (sync, in the checkout transaction: start or renew); `PosDiscountRemoved`, `PosOrderVoided`, `PosOrderRefunded` (give uses back; a refunded membership line ends it); `PosOrderOpened` (apply cover); `PaymentSucceeded` / `PaymentFailed` (recurring renewal charges).
**Emits:** none yet; `MembershipRenewed`, `MembershipExpiring` and `MembershipRenewalFailed` arrive with notifications (Phase 11).
**Depends on:** Pos, Payment, Catalog, Customer.

### Commission (L6) — as built in Phase 13 (ADR-018)
**Responsibility:** commission rules (precedence, tiers, effective dates), the append-only commission ledger, statements with deductions that lock on approval, the statement PDF and payroll CSV.
**Public actions:** `CommissionLedger` (earn, reverse), `Statements` (generate, deductions, approve); support `RuleResolver`, `CommissionPresenter`, `StatementDocuments`.
**Listens:** `PosOrderCompleting` (earn) and `PosOrderRefunding` (reverse), both inside the POS transactions.
**Depends on:** Pos, Catalog, Inventory (categories), Staff, Core.

### AiStudio (L6) — as built in Phase 9 (ADR-014)
**Responsibility:** try-on sessions (one private, EXIF-stripped original per session, never modified), generations on the `ai` queue, saved styles, "Which style suits me?" recommendations, per-customer daily and per-salon monthly limits with the `ai_generation` usage meter, and privacy deletion (on request and after the retention days).
**Public actions:** `StartSession`, `RequestGeneration` (limits checked under a lock on the customer row), `DeleteSession`, `PurgeExpiredOriginals` (scheduled `ai-studio:purge`); jobs `GenerateHairstyleJob` (queue `ai`, 3 tries) and `PurgeStudioMedia` (queue `media`); support `PhotoPreparer`, `StudioLimits`, `Recommender` (deterministic rules), `StyleMapper`, `Watermark`.
**Emits:** `GenerationFinished` (broadcast `ai.generation.finished` on `customer.{account}`, ids only).
**Depends on:** HairHistory (styles, favourites, history), Catalog (service mapping), Staff (barber specialties), Customer, Core (`AiImageProvider`, `StorageService`, `UsageMeter`, features). `AiTextProvider` is not used yet: recommendations are rule-based (ADR-014).

### Smart (L6) — as built in Phase 10 (ADR-015)
**Responsibility:** rebooking predictions and reminders, barber matching, the walk-in queue.
**Public actions:** `ComputeCustomerInsights` (nightly `smart:insights`), `SendRebookingReminders` (hourly `smart:rebooking-reminders`), `SnoozeRebooking`, `ManageQueue` (join, leave, call next, call, assign, start, finish, reorder, sync from a booking); support `IntervalPredictor`, `RebookingSettings`, `MatchScorer` (pure), `MatchingService`, `QueueEstimator`, `QueueAccess`, `QueuePresenter`, `CustomerContext`.
**Listens:** `BookingCreated` (a recent reminder becomes "booked"), `BookingChanged` (keeps queue entries in step with their bookings and re-estimates the branch's line).
**Emits:** `QueueChanged` (branch channel, `queue.changed`), `QueueEntryUpdated` (customer channel, `queue.updated`); notifications `smart.rebooking_due`, `queue.you_are_next`, `queue.called` through `NotificationChannel` (real delivery in Phase 11).
**Depends on:** Booking (availability, CreateBooking, statuses), Catalog, Staff (schedules, barbers), Customer, HairHistory (style → specialty), Core.

### Notification (L7) — as built in Phase 11 (ADR-016)
**Responsibility:** routing every event to its channels (push, in-app, email, WhatsApp, SMS) by salon settings, customer preferences and consent; templates per event, channel and language; the in-app centres; `notification_logs`; the consent ledger; WhatsApp accounts, template sync and webhooks.
**Public actions:** `NotificationService::send` (implements `Core\Contracts\NotificationChannel`), `NotifyExpiringMemberships` (daily `notifications:membership-expiring`); jobs `SendNotification` (one per channel), `SyncWhatsAppTemplates`, `ProcessWhatsAppWebhook`; support `NotificationCatalog`, `NotificationRouter`, `ConsentLedger`, `TemplateRenderer`, `VariableEnricher`, `Recipient`, `InAppPresenter`.
**Providers:** `FcmPushProvider` (`PushProvider`), `CloudApiWhatsAppProvider` (`WhatsAppProvider`), Laravel mail (`NotificationMail`); SMS stays on the log provider. Bound in `NotificationServiceProvider` when configured, otherwise the fakes.
**Listens:** `BookingConfirmed`, `BookingRescheduled`, `BookingCancelled`, `BookingCreated` (staff alert for app bookings), `LoyaltyRewardReady`, `PosOrderCompleted` (receipt). Earlier phases' direct calls (reminders, queue, rebooking, time off) go through the contract.
**Depends on:** Booking, Customer, Staff, Loyalty, Membership, Pos (read for variables), Core.

### Analytics (L7) — as built in Phase 12 (ADR-017)
**Responsibility:** `metrics_daily` (salon, branch, barber and service rows per local day), KPI queries, the dashboard home, reports and the CSV export, within each user's analytics permissions.
**Public actions:** `AggregateDay`, `AggregateRange` (`analytics:aggregate`, every 15 minutes; backfill with `--from/--to`).
**Read services:** `KpiQuery` (totals, comparisons, series, statuses, top services, barbers, customer mix, inactive count, loyalty, memberships), `AnalyticsView` (permissions + filters), `DateRange`. The Assistant's tools use these.
**Depends on:** read-only access to Booking, Pos, Payment, Staff (schedules), Catalog, Customer, Loyalty, Membership; Core.

### Marketing (L8) — as built in Phase 11 (ADR-016)
**Responsibility:** segments, campaigns with maker-checker approval, recipients, throttled sending with a frequency cap and A/B split, offer codes at the POS, reactivation automations, click tracking and booking attribution, reports.
**Public actions:** `ManageCampaigns` (submit, approve, reject, cancel), `DispatchCampaigns` (every minute `marketing:dispatch`), job `SendCampaignBatch`, `OfferCodes` (apply at the till, redeem on completion), `RunAutomationRules` (daily `marketing:automations`); support `SegmentRules`, `Reachability`, `CampaignReport`, `CampaignPresenter`.
**Listens:** `BookingCreated` (attribution), `PosOrderCompleted` (offer-code redemptions).
**Depends on:** Notification (send, router, consent), Customer, Booking, Pos, Catalog, Staff, Membership, Loyalty (read for segments), Core.

### Assistant (L8) — as built in Phase 12 (ADR-017)
**Responsibility:** the business assistant: the safe tool library, the function-calling loop, the number-provenance check, conversations, usage limits.
**Public actions:** `AskAssistant` (stores the question, checks limits), job `AnswerQuestion` (tool loop on the `ai` queue); support `ToolRegistry`, `NumberGuard`, `AssistantLimits`, `AssistantPresenter`; provider `ClaudeTextProvider` (Anthropic SDK) behind `Core\Contracts\AiTextProvider`.
**Depends on:** Analytics (`AnalyticsView`, `KpiQuery`), Core (AiTextProvider, UsageMeter, Features, Settings).

### Billing (L8) — as built in Phase 14 (ADR-019)
**Responsibility:** the platform catalog (plans, add-ons, coupons), salon subscriptions and their lifecycle, day-based proration, platform invoices and payments, the credit ledger, dunning, computing `salon_features`, plan limits and usage alerts, the Super Admin console and support access. (The planned separate Admin module is folded in: its pages are thin controllers over Billing.)
**Public actions:** `Subscriptions` (startTrial, subscribe, convertTrial, previewChange, changePlan, addAddon, removeAddon, applyCoupon, cancel, resume, rollPeriod, afterPayment, setStatusByAdmin), `Invoicing` (issue, void), `PlatformPayments` (checkout, handleWebhook, recordManual), `RunBilling` (daily `billing:run`), `CheckUsage` (hourly `billing:usage-check`), `SupportAccess` (start, redeem, end); support `Proration`, `Entitlements` (implements `Core\Contracts\PlanLimits`), `FeatureSync`, `PlatformMetrics`, `PlatformSettings`, `InvoiceDocument`, `BillingPresenter`.
**Listens:** `Payment\Events\GatewayWebhookUnmatched` (platform invoice payments), `Illuminate\Auth\Events\Logout` (closes a support session).
**Called by lower modules only through Core contracts:** `PlanLimits` (Salon `SaveBranch`, Staff `InviteStaff`, Core `DiskStorageService`, AiStudio `StudioLimits`, Notification router) and `UsageMeter` (new `whatsapp_message` meter).
**Middleware:** `Core\Http\Middleware\EnsureSalonWritable` (`tenant.writable`, read-only while suspended), `ExpireSupportSession`, `Core\Http\Middleware\CountApiRequest` (API usage).
**Depends on:** Payment (gateway, webhook event), Notification (via `NotificationChannel`), Core.

---

## Enforcement

- A `tests/Architecture` Pest arch test fails the build when a module imports a class from a higher layer or another module's `Models\*` outside its `Contracts\*`, `Actions\*`, `Events\*` or `Queries\*`.
- Each module registers its routes, policies, listeners and price adjusters in its own `ServiceProvider`. Disabling a module's provider must not break lower modules (checked by the arch test).
- Feature gates (`salon_features`): `ai_studio`, `loyalty`, `membership`, `whatsapp`, `marketing`, `advanced_pos`, `inventory`, `commission`, `assistant`, `smart_queue`, `rebooking`. The middleware `feature:{key}` returns `FEATURE_NOT_AVAILABLE` (403).
