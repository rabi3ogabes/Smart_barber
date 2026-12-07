<?php

namespace App\Core\Exceptions;

/**
 * Machine-readable error codes (api-map.md). Apps translate them locally;
 * the server message comes from lang/{ar,en}/errors.php.
 */
enum ErrorCode: string
{
    case ValidationFailed = 'VALIDATION_FAILED';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case RateLimited = 'RATE_LIMITED';
    case ServerError = 'SERVER_ERROR';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';
    case OtpInvalid = 'OTP_INVALID';
    case OtpExpired = 'OTP_EXPIRED';
    case OtpTooManyAttempts = 'OTP_TOO_MANY_ATTEMPTS';
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case TwoFactorRequired = 'TWO_FACTOR_REQUIRED';
    case TwoFactorInvalid = 'TWO_FACTOR_INVALID';
    case TwoFactorEnrollmentRequired = 'TWO_FACTOR_ENROLLMENT_REQUIRED';
    case SalonSelectionRequired = 'SALON_SELECTION_REQUIRED';
    case NoActiveMembership = 'NO_ACTIVE_MEMBERSHIP';
    case MembershipInactive = 'MEMBERSHIP_INACTIVE';
    case SalonSuspended = 'SALON_SUSPENDED';
    case FeatureNotAvailable = 'FEATURE_NOT_AVAILABLE';
    case RefreshTokenInvalid = 'REFRESH_TOKEN_INVALID';
    case RefreshTokenReused = 'REFRESH_TOKEN_REUSED';
    case ChallengeExpired = 'CHALLENGE_EXPIRED';
    case IdempotencyKeyRequired = 'IDEMPOTENCY_KEY_REQUIRED';
    case IdempotencyKeyInvalid = 'IDEMPOTENCY_KEY_INVALID';
    case IdempotencyKeyReused = 'IDEMPOTENCY_KEY_REUSED';
    case IdempotencyInProgress = 'IDEMPOTENCY_IN_PROGRESS';
    case LastActiveBranch = 'LAST_ACTIVE_BRANCH';
    case LastActiveOwner = 'LAST_ACTIVE_OWNER';
    case CannotChangeOwnAccess = 'CANNOT_CHANGE_OWN_ACCESS';
    case InvitationInvalid = 'INVITATION_INVALID';
    case InvitationAccountMismatch = 'INVITATION_ACCOUNT_MISMATCH';
    case AlreadyMember = 'ALREADY_MEMBER';
    case RoleNotAssignable = 'ROLE_NOT_ASSIGNABLE';
    case ScheduleRangesOverlap = 'SCHEDULE_RANGES_OVERLAP';
    case TimeOffNotPending = 'TIME_OFF_NOT_PENDING';
    case TimeOffOverlaps = 'TIME_OFF_OVERLAPS';
    case ServiceUnavailableAtBranch = 'SERVICE_UNAVAILABLE_AT_BRANCH';
    case BarberNotEligible = 'BARBER_NOT_ELIGIBLE';
    case CatalogSelectionInvalid = 'CATALOG_SELECTION_INVALID';
    case CategoryNotEmpty = 'CATEGORY_NOT_EMPTY';
    case BookingSlotTaken = 'BOOKING_SLOT_TAKEN';
    case BookingOutsideHours = 'BOOKING_OUTSIDE_HOURS';
    case BookingLeadTime = 'BOOKING_LEAD_TIME';
    case BookingTooFarAhead = 'BOOKING_TOO_FAR_AHEAD';
    case BookingInPast = 'BOOKING_IN_PAST';
    case BookingInvalidTransition = 'BOOKING_INVALID_TRANSITION';
    case BookingCancelWindowPassed = 'BOOKING_CANCEL_WINDOW_PASSED';
    case BookingNotStarted = 'BOOKING_NOT_STARTED';
    case ReviewNotAllowed = 'REVIEW_NOT_ALLOWED';
    case ReviewAlreadySubmitted = 'REVIEW_ALREADY_SUBMITTED';
    case InvalidSalonCode = 'INVALID_SALON_CODE';
    case PaymentMethodInvalid = 'PAYMENT_METHOD_INVALID';
    case PaymentAmountInvalid = 'PAYMENT_AMOUNT_INVALID';
    case PaymentTenderedTooLow = 'PAYMENT_TENDERED_TOO_LOW';
    case PaymentGatewayUnavailable = 'PAYMENT_GATEWAY_UNAVAILABLE';
    case PaymentsDoNotCoverTotal = 'PAYMENTS_DO_NOT_COVER_TOTAL';
    case RefundNotAllowed = 'REFUND_NOT_ALLOWED';
    case RefundExceedsPayment = 'REFUND_EXCEEDS_PAYMENT';
    case RefundQuantityInvalid = 'REFUND_QUANTITY_INVALID';
    case PosOrderNotDraft = 'POS_ORDER_NOT_DRAFT';
    case PosOrderNotCompleted = 'POS_ORDER_NOT_COMPLETED';
    case PosOrderEmpty = 'POS_ORDER_EMPTY';
    case PosItemInvalid = 'POS_ITEM_INVALID';
    case DiscountInvalid = 'DISCOUNT_INVALID';
    case DiscountApprovalRequired = 'DISCOUNT_APPROVAL_REQUIRED';
    case CashShiftRequired = 'CASH_SHIFT_REQUIRED';
    case CashShiftAlreadyOpen = 'CASH_SHIFT_ALREADY_OPEN';
    case CashShiftNotOpen = 'CASH_SHIFT_NOT_OPEN';
    case CustomerRequired = 'CUSTOMER_REQUIRED';
    case LoyaltyRulesInvalid = 'LOYALTY_RULES_INVALID';
    case LoyaltyRulesLocked = 'LOYALTY_RULES_LOCKED';
    case LoyaltyNotAvailable = 'LOYALTY_NOT_AVAILABLE';
    case LoyaltyInsufficientPoints = 'LOYALTY_INSUFFICIENT_POINTS';
    case LoyaltyBelowMinimum = 'LOYALTY_BELOW_MINIMUM';
    case LoyaltyRedeemTooLarge = 'LOYALTY_REDEEM_TOO_LARGE';
    case LoyaltyAlreadyApplied = 'LOYALTY_ALREADY_APPLIED';
    case LoyaltyRewardUnavailable = 'LOYALTY_REWARD_UNAVAILABLE';
    case LoyaltyRewardNotApplicable = 'LOYALTY_REWARD_NOT_APPLICABLE';
    case MembershipPlanInvalid = 'MEMBERSHIP_PLAN_INVALID';
    case MembershipAlreadyActive = 'MEMBERSHIP_ALREADY_ACTIVE';
    case MembershipNotUsable = 'MEMBERSHIP_NOT_USABLE';
    case MembershipNothingToApply = 'MEMBERSHIP_NOTHING_TO_APPLY';
    case MembershipDailyLimit = 'MEMBERSHIP_DAILY_LIMIT';
    case MembershipQuotaUsed = 'MEMBERSHIP_QUOTA_USED';
    case MembershipPauseNotAllowed = 'MEMBERSHIP_PAUSE_NOT_ALLOWED';
    case MembershipInvalidTransition = 'MEMBERSHIP_INVALID_TRANSITION';
    case PhotoConsentRequired = 'PHOTO_CONSENT_REQUIRED';
    case HairHistoryNotOpen = 'HAIR_HISTORY_NOT_OPEN';
    case HairStyleInvalid = 'HAIR_STYLE_INVALID';
    case HairPhotoLimit = 'HAIR_PHOTO_LIMIT';
    case NothingToRepeat = 'NOTHING_TO_REPEAT';
    case AiPhotoInvalid = 'AI_PHOTO_INVALID';
    case AiSessionExpired = 'AI_SESSION_EXPIRED';
    case AiGenerationNotReady = 'AI_GENERATION_NOT_READY';
    case AiStudioDailyLimit = 'AI_STUDIO_DAILY_LIMIT';
    case AiStudioMonthlyLimit = 'AI_STUDIO_MONTHLY_LIMIT';
    case AiStudioUnavailable = 'AI_STUDIO_UNAVAILABLE';
    case QueueAlreadyJoined = 'QUEUE_ALREADY_JOINED';
    case QueueClosed = 'QUEUE_CLOSED';
    case QueueFull = 'QUEUE_FULL';
    case QueueInvalidTransition = 'QUEUE_INVALID_TRANSITION';
    case CampaignInvalidTransition = 'CAMPAIGN_INVALID_TRANSITION';
    case CampaignIncomplete = 'CAMPAIGN_INCOMPLETE';
    case CampaignSelfApproval = 'CAMPAIGN_SELF_APPROVAL';
    case OfferCodeInvalid = 'OFFER_CODE_INVALID';
    case OfferCodeUsedUp = 'OFFER_CODE_USED_UP';
    case AssistantDailyLimit = 'ASSISTANT_DAILY_LIMIT';
    case AssistantMonthlyLimit = 'ASSISTANT_MONTHLY_LIMIT';
    case AssistantUnavailable = 'ASSISTANT_UNAVAILABLE';
    case AssistantBusy = 'ASSISTANT_BUSY';
    case StockInsufficient = 'STOCK_INSUFFICIENT';
    case InventoryInvalidTransition = 'INVENTORY_INVALID_TRANSITION';
    case StocktakeOpen = 'STOCKTAKE_OPEN';
    case ProductNotFound = 'PRODUCT_NOT_FOUND';
    case CommissionRuleInvalid = 'COMMISSION_RULE_INVALID';
    case CommissionStatementLocked = 'COMMISSION_STATEMENT_LOCKED';
    case CommissionPeriodInvalid = 'COMMISSION_PERIOD_INVALID';
    case BillingNoSubscription = 'BILLING_NO_SUBSCRIPTION';
    case BillingSubscriptionExists = 'BILLING_SUBSCRIPTION_EXISTS';
    case BillingPlanInvalid = 'BILLING_PLAN_INVALID';
    case BillingPlanLimitExceeded = 'BILLING_PLAN_LIMIT_EXCEEDED';
    case BillingInvalidTransition = 'BILLING_INVALID_TRANSITION';
    case CouponInvalid = 'COUPON_INVALID';
    case InvoiceNotPayable = 'INVOICE_NOT_PAYABLE';
    case PlanLimitReached = 'PLAN_LIMIT_REACHED';
    case SalonReadOnly = 'SALON_READ_ONLY';
    case ImpersonationInvalid = 'IMPERSONATION_INVALID';
    case WalletNotAvailable = 'WALLET_NOT_AVAILABLE';
    case WalletAlreadyStamped = 'WALLET_ALREADY_STAMPED';
    case WalletProviderOff = 'WALLET_PROVIDER_OFF';
    case NearbyOutsideLimits = 'NEARBY_OUTSIDE_LIMITS';
    case NearbyNotAvailable = 'NEARBY_NOT_AVAILABLE';

    public function status(): int
    {
        return match ($this) {
            self::ValidationFailed, self::OtpInvalid, self::OtpExpired, self::TwoFactorInvalid,
            self::IdempotencyKeyReused, self::IdempotencyKeyInvalid, self::InvalidCredentials,
            self::LastActiveBranch, self::LastActiveOwner, self::CannotChangeOwnAccess, self::InvitationAccountMismatch,
            self::AlreadyMember, self::ScheduleRangesOverlap, self::TimeOffNotPending, self::TimeOffOverlaps,
            self::ServiceUnavailableAtBranch, self::BarberNotEligible, self::CatalogSelectionInvalid, self::CategoryNotEmpty,
            self::BookingOutsideHours, self::BookingLeadTime, self::BookingTooFarAhead, self::BookingInPast,
            self::BookingCancelWindowPassed, self::BookingNotStarted, self::ReviewNotAllowed => 422,
            self::BookingSlotTaken, self::BookingInvalidTransition, self::ReviewAlreadySubmitted => 409,
            self::InvitationInvalid => 410,
            self::RoleNotAssignable => 403,
            self::Unauthenticated, self::RefreshTokenInvalid, self::RefreshTokenReused,
            self::ChallengeExpired, self::MembershipInactive => 401,
            self::Forbidden, self::NoActiveMembership, self::SalonSuspended, self::FeatureNotAvailable,
            self::TwoFactorEnrollmentRequired => 403,
            self::NotFound, self::InvalidSalonCode => 404,
            self::PaymentMethodInvalid, self::PaymentAmountInvalid, self::PaymentTenderedTooLow, self::PaymentsDoNotCoverTotal, self::RefundExceedsPayment, self::RefundQuantityInvalid, self::PosOrderEmpty, self::PosItemInvalid, self::DiscountInvalid => 422,
            self::PaymentGatewayUnavailable => 503,
            self::RefundNotAllowed, self::PosOrderNotDraft, self::PosOrderNotCompleted, self::CashShiftRequired, self::CashShiftAlreadyOpen, self::CashShiftNotOpen => 409,
            self::DiscountApprovalRequired => 403,
            self::CustomerRequired, self::LoyaltyRulesInvalid, self::LoyaltyInsufficientPoints, self::LoyaltyBelowMinimum, self::LoyaltyRedeemTooLarge,
            self::LoyaltyRewardNotApplicable, self::MembershipPlanInvalid, self::MembershipNothingToApply, self::MembershipDailyLimit,
            self::MembershipQuotaUsed, self::MembershipPauseNotAllowed => 422,
            self::LoyaltyRulesLocked, self::LoyaltyNotAvailable, self::LoyaltyAlreadyApplied, self::LoyaltyRewardUnavailable,
            self::MembershipAlreadyActive, self::MembershipNotUsable, self::MembershipInvalidTransition => 409,
            self::PhotoConsentRequired, self::HairHistoryNotOpen => 409,
            self::HairStyleInvalid, self::HairPhotoLimit => 422,
            self::NothingToRepeat => 404,
            self::AiPhotoInvalid => 422,
            self::AiSessionExpired, self::AiGenerationNotReady => 409,
            self::AiStudioDailyLimit, self::AiStudioMonthlyLimit => 429,
            self::AiStudioUnavailable => 503,
            self::QueueAlreadyJoined, self::QueueClosed, self::QueueFull, self::QueueInvalidTransition => 409,
            self::CampaignInvalidTransition, self::OfferCodeUsedUp => 409,
            self::CampaignIncomplete, self::OfferCodeInvalid => 422,
            self::CampaignSelfApproval => 403,
            self::AssistantDailyLimit, self::AssistantMonthlyLimit => 429,
            self::AssistantUnavailable => 503,
            self::AssistantBusy => 409,
            self::StockInsufficient, self::InventoryInvalidTransition, self::StocktakeOpen, self::CommissionStatementLocked => 409,
            self::ProductNotFound => 404,
            self::CommissionRuleInvalid, self::CommissionPeriodInvalid => 422,
            self::BillingNoSubscription => 404,
            self::BillingSubscriptionExists, self::BillingPlanLimitExceeded, self::BillingInvalidTransition, self::InvoiceNotPayable => 409,
            self::BillingPlanInvalid, self::CouponInvalid => 422,
            self::PlanLimitReached => 403,
            self::SalonReadOnly => 423,
            self::ImpersonationInvalid => 410,
            self::WalletNotAvailable, self::WalletAlreadyStamped, self::NearbyNotAvailable => 409,
            self::WalletProviderOff => 503,
            self::NearbyOutsideLimits => 422,

            self::MethodNotAllowed => 405,
            self::IdempotencyInProgress, self::SalonSelectionRequired, self::TwoFactorRequired => 409,
            self::IdempotencyKeyRequired => 428,
            self::RateLimited, self::OtpTooManyAttempts => 429,
            self::ServiceUnavailable => 503,
            self::ServerError => 500,
        };
    }

    public function message(): string
    {
        return __('errors.'.$this->value);
    }
}
