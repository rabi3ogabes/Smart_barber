<?php

use App\Core\CoreServiceProvider;
use App\Modules\AiStudio\AiStudioServiceProvider;
use App\Modules\Analytics\AnalyticsServiceProvider;
use App\Modules\Assistant\AssistantServiceProvider;
use App\Modules\Billing\BillingServiceProvider;
use App\Modules\Booking\BookingServiceProvider;
use App\Modules\Catalog\CatalogServiceProvider;
use App\Modules\Commission\CommissionServiceProvider;
use App\Modules\Customer\CustomerServiceProvider;
use App\Modules\HairHistory\HairHistoryServiceProvider;
use App\Modules\Inventory\InventoryServiceProvider;
use App\Modules\Loyalty\LoyaltyServiceProvider;
use App\Modules\Marketing\MarketingServiceProvider;
use App\Modules\Membership\MembershipServiceProvider;
use App\Modules\Nearby\NearbyServiceProvider;
use App\Modules\Notification\NotificationServiceProvider;
use App\Modules\Payment\PaymentServiceProvider;
use App\Modules\Pos\PosServiceProvider;
use App\Modules\Salon\SalonServiceProvider;
use App\Modules\Smart\SmartServiceProvider;
use App\Modules\Staff\StaffServiceProvider;
use App\Modules\Wallet\WalletServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    SalonServiceProvider::class,
    PaymentServiceProvider::class,
    StaffServiceProvider::class,
    CatalogServiceProvider::class,
    CustomerServiceProvider::class,
    BookingServiceProvider::class,
    InventoryServiceProvider::class,
    PosServiceProvider::class,
    HairHistoryServiceProvider::class,
    MembershipServiceProvider::class,
    LoyaltyServiceProvider::class,
    CommissionServiceProvider::class,
    AiStudioServiceProvider::class,
    SmartServiceProvider::class,
    NotificationServiceProvider::class,
    MarketingServiceProvider::class,
    AnalyticsServiceProvider::class,
    AssistantServiceProvider::class,
    BillingServiceProvider::class,
    WalletServiceProvider::class,
    NearbyServiceProvider::class,
    HorizonServiceProvider::class,
];
