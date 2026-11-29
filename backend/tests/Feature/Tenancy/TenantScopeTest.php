<?php

use App\Core\Features\Feature;
use App\Core\Features\SalonFeature;
use App\Core\Identity\Models\User;
use App\Core\Media\Media;
use App\Core\Settings\Setting;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\SalonMembership;
use App\Core\Tenancy\Tenancy;
use App\Core\Tenancy\TenantNotResolved;
use App\Modules\AiStudio\Models\Generation as AiGeneration;
use App\Modules\AiStudio\Models\Recommendation as AiRecommendation;
use App\Modules\AiStudio\Models\SavedStyle as AiSavedStyle;
use App\Modules\AiStudio\Models\StudioSession;
use App\Modules\Analytics\Models\MetricDaily;
use App\Modules\Assistant\Models\AssistantConversation;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\BookingReview;
use App\Modules\Catalog\Models\BarberService;
use App\Modules\Catalog\Models\BranchService;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Catalog\Models\ServiceBundle;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Commission\Models\CommissionDeduction;
use App\Modules\Commission\Models\CommissionRule;
use App\Modules\Commission\Models\CommissionStatement;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerDue;
use App\Modules\HairHistory\Models\FavouriteStyle;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\HairHistory\Models\HairHistoryPhoto;
use App\Modules\HairHistory\Models\PhotoConsent;
use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\PurchaseOrder;
use App\Modules\Inventory\Models\Stocktake;
use App\Modules\Inventory\Models\Supplier;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Marketing\Models\AutomationRule;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Marketing\Models\OfferCode;
use App\Modules\Marketing\Models\Segment;
use App\Modules\Membership\Models\CustomerMembership;
use App\Modules\Membership\Models\MembershipCharge;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipPlanService;
use App\Modules\Membership\Models\MembershipUsage;
use App\Modules\Notification\Models\CommunicationConsent;
use App\Modules\Notification\Models\InAppNotification;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Models\NotificationTemplate;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Models\WhatsAppContact;
use App\Modules\Notification\Models\WhatsAppTemplate;
use App\Modules\Payment\Models\Payment;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Pos\Models\CashShift;
use App\Modules\Pos\Models\Invoice;
use App\Modules\Pos\Models\PosOrder;
use App\Modules\Salon\Models\BranchClosure;
use App\Modules\Salon\Models\BranchOpeningHour;
use App\Modules\Smart\Models\CustomerInsight;
use App\Modules\Smart\Models\QueueEntry;
use App\Modules\Smart\Models\RebookingReminder;
use App\Modules\Staff\Models\Barber;
use App\Modules\Staff\Models\BarberBreak;
use App\Modules\Staff\Models\BarberScheduleOverride;
use App\Modules\Staff\Models\BarberWorkingHour;
use App\Modules\Staff\Models\StaffInvitation;
use App\Modules\Staff\Models\TimeOffRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CountBranchesJob;

it('fails closed when no salon is set', function () {
    $this->makeSalon();
    Branch::query()->count();
})->throws(TenantNotResolved::class);

it('refuses to create tenant rows without a salon', function () {
    Branch::query()->create(['name' => ['ar' => 'x', 'en' => 'x']]);
})->throws(TenantNotResolved::class);

it('refuses to write rows for another salon', function () {
    ['salon' => $a] = $this->makeSalon('salon-a');
    ['salon' => $b] = $this->makeSalon('salon-b');

    Tenancy::runAs($a, function () use ($b) {
        $branch = new Branch(['name' => ['ar' => 'x', 'en' => 'x']]);
        $branch->forceFill(['salon_id' => $b->getKey()])->save();
    });
})->throws(TenantNotResolved::class);

it('refuses to move a row to another salon', function () {
    ['salon' => $a, 'branch' => $branch] = $this->makeSalon('salon-a');
    ['salon' => $b] = $this->makeSalon('salon-b');

    Tenancy::runAs($a, fn () => $branch->forceFill(['salon_id' => $b->getKey()])->save());
})->throws(TenantNotResolved::class);

/*
| Every tenant model: salon A only ever sees its own rows. Extend this dataset in every phase.
*/
dataset('tenant models', [
    'branches' => [fn () => Branch::factory()->create()],
    'memberships' => [fn () => SalonMembership::query()->firstOrFail()],
    'settings' => [function () {
        Settings::set(Tenancy::current(), 'booking.auto_confirm', true);

        return Setting::query()->firstOrFail();
    }],
    'salon features' => [function () {
        Feature::enable(Tenancy::current(), Feature::LOYALTY);

        return SalonFeature::query()->firstOrFail();
    }],
    // Phase 2
    'branch opening hours' => [fn () => BranchOpeningHour::query()->create(['branch_id' => Branch::query()->value('id'), 'weekday' => 1, 'opens_at' => '10:00', 'closes_at' => '22:00'])],
    'branch closures' => [fn () => BranchClosure::query()->create(['branch_id' => null, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-01'])],
    'staff invitations' => [fn () => StaffInvitation::query()->create(['email' => 'x@example.test', 'role_names' => ['barber'], 'branch_ids' => [], 'token_hash' => hash('sha256', Str::random(48)), 'invited_by' => User::factory()->create()->id, 'expires_at' => now()->addDay()])],
    'barbers' => [fn () => Barber::factory()->create()],
    'barber working hours' => [fn () => BarberWorkingHour::query()->create(['barber_id' => Barber::factory()->create()->id, 'branch_id' => Branch::query()->value('id'), 'weekday' => 1, 'starts_at' => '10:00', 'ends_at' => '18:00'])],
    'barber breaks' => [fn () => BarberBreak::query()->create(['barber_id' => Barber::factory()->create()->id, 'branch_id' => Branch::query()->value('id'), 'weekday' => 1, 'starts_at' => '13:00', 'ends_at' => '13:30'])],
    'schedule overrides' => [fn () => BarberScheduleOverride::query()->create(['barber_id' => Barber::factory()->create()->id, 'branch_id' => Branch::query()->value('id'), 'date' => '2027-01-04', 'type' => 'day_off'])],
    'time off requests' => [fn () => TimeOffRequest::query()->create(['barber_id' => Barber::factory()->create()->id, 'starts_at' => '2027-01-04 00:00:00', 'ends_at' => '2027-01-05 00:00:00', 'type' => 'annual', 'status' => 'pending'])],
    // Phase 3
    'service categories' => [fn () => ServiceCategory::factory()->create()],
    'services' => [fn () => Service::factory()->create()],
    'service add-ons' => [fn () => ServiceAddon::query()->create(['name' => ['ar' => 'x', 'en' => 'x'], 'price' => 1000])],
    'service bundles' => [fn () => ServiceBundle::query()->create(['name' => ['ar' => 'x', 'en' => 'x'], 'price' => 1000])],
    'branch prices' => [fn () => BranchService::query()->create(['branch_id' => Branch::query()->value('id'), 'service_id' => Service::factory()->create()->id, 'price_override' => 500])],
    'barber prices' => [fn () => BarberService::query()->create(['barber_id' => Barber::factory()->create()->id, 'service_id' => Service::factory()->create()->id, 'price_override' => 500])],
    // Phase 4
    'customers' => [fn () => Customer::query()->create(['name' => 'X', 'phone' => '+97455000099'])],
    'customer dues' => [fn () => CustomerDue::query()->create(['customer_id' => Customer::query()->create(['name' => 'Y', 'phone' => '+97455000098'])->id, 'type' => 'no_show_fee', 'amount' => 100, 'currency' => 'QAR'])],
    'bookings' => [function () {
        $barber = Barber::factory()->create();
        $customer = Customer::query()->create(['name' => 'Z', 'phone' => '+97455000097']);

        return Booking::query()->create(['branch_id' => Branch::query()->value('id'), 'customer_id' => $customer->id, 'barber_id' => $barber->id, 'starts_at' => '2027-01-04 07:00:00', 'ends_at' => '2027-01-04 07:30:00', 'blocked_until' => '2027-01-04 07:35:00', 'status' => 'confirmed', 'source' => 'dashboard', 'subtotal_amount' => 100, 'total_amount' => 100, 'currency' => 'QAR', 'quote_snapshot' => []]);
    }],
    // Phase 5–6
    'booking reviews' => [function () {
        $customer = Customer::query()->create(['name' => 'R', 'phone' => '+97455000096']);
        $barber = Barber::factory()->create();
        $booking = Booking::query()->create(['branch_id' => Branch::query()->value('id'), 'customer_id' => $customer->id, 'barber_id' => $barber->id, 'starts_at' => '2027-01-04 07:00:00', 'ends_at' => '2027-01-04 07:30:00', 'blocked_until' => '2027-01-04 07:35:00', 'status' => 'completed', 'source' => 'dashboard', 'subtotal_amount' => 100, 'total_amount' => 100, 'currency' => 'QAR', 'quote_snapshot' => []]);

        return BookingReview::query()->create(['booking_id' => $booking->id, 'branch_id' => $booking->branch_id, 'customer_id' => $customer->id, 'barber_id' => $barber->id, 'rating' => 5]);
    }],
    'payment methods' => [fn () => PaymentMethod::query()->create(['code' => 'cash', 'name' => ['ar' => 'x', 'en' => 'x'], 'type' => 'cash'])],
    'products' => [fn () => Product::query()->create(['name' => ['ar' => 'x', 'en' => 'x'], 'sku' => 'S1', 'retail_price' => 100])],
    'pos orders' => [fn () => PosOrder::query()->create(['branch_id' => Branch::query()->value('id'), 'status' => 'draft', 'currency' => 'QAR', 'opened_by' => User::factory()->create()->id])],
    'payments' => [function () {
        $order = PosOrder::query()->create(['branch_id' => Branch::query()->value('id'), 'status' => 'draft', 'currency' => 'QAR', 'opened_by' => User::factory()->create()->id]);
        $method = PaymentMethod::query()->create(['code' => 'card', 'name' => ['ar' => 'x', 'en' => 'x'], 'type' => 'card_terminal']);

        return Payment::query()->create(['payable_type' => 'pos_order', 'payable_id' => $order->id, 'payment_method_id' => $method->id, 'kind' => 'payment', 'amount' => 100, 'currency' => 'QAR', 'status' => 'succeeded', 'succeeded_at' => now()]);
    }],
    'cash shifts' => [fn () => CashShift::query()->create(['branch_id' => Branch::query()->value('id'), 'status' => 'open', 'opened_by' => User::factory()->create()->id, 'opened_at' => now(), 'opening_float' => 0, 'currency' => 'QAR'])],
    'invoices' => [function () {
        $order = PosOrder::query()->create(['branch_id' => Branch::query()->value('id'), 'status' => 'draft', 'currency' => 'QAR', 'opened_by' => User::factory()->create()->id]);

        return Invoice::query()->create(['branch_id' => $order->branch_id, 'pos_order_id' => $order->id, 'kind' => 'invoice', 'year' => 2027, 'sequence' => 1, 'number' => 'INV-2027-000001', 'issued_at' => now(), 'seller_snapshot' => [], 'lines_snapshot' => [], 'subtotal_amount' => 0, 'tax_amount' => 0, 'total_amount' => 0, 'currency' => 'QAR']);
    }],
    'loyalty programs' => [fn () => LoyaltyProgram::query()->create(['type' => 'points', 'name' => ['ar' => 'x', 'en' => 'x'], 'rules' => ['earn_per_unit' => 1, 'point_value' => 1, 'min_redeem' => 1]])],
    'loyalty accounts' => [fn () => LoyaltyAccount::query()->create(['program_id' => LoyaltyProgram::query()->create(['type' => 'points', 'name' => ['ar' => 'x', 'en' => 'x'], 'rules' => []])->id, 'customer_id' => Customer::query()->create(['name' => 'L', 'phone' => '+97455000095'])->id])],
    'loyalty transactions' => [fn () => LoyaltyTransaction::query()->create(['program_id' => LoyaltyProgram::query()->create(['type' => 'points', 'name' => ['ar' => 'x', 'en' => 'x'], 'rules' => []])->id, 'customer_id' => Customer::query()->create(['name' => 'L', 'phone' => '+97455000094'])->id, 'type' => 'adjust', 'points' => 5, 'source_type' => 'adjustment', 'reason' => 'x'])],
    'loyalty rewards' => [fn () => LoyaltyReward::query()->create(['program_id' => LoyaltyProgram::query()->create(['type' => 'punch_card', 'name' => ['ar' => 'x', 'en' => 'x'], 'rules' => []])->id, 'customer_id' => Customer::query()->create(['name' => 'L', 'phone' => '+97455000093'])->id, 'status' => 'available'])],
    'membership plans' => [fn () => MembershipPlan::query()->create(['name' => ['ar' => 'x', 'en' => 'x'], 'price' => 100, 'period' => 'monthly'])],
    'membership plan services' => [fn () => MembershipPlanService::query()->create(['plan_id' => MembershipPlan::query()->create(['name' => ['ar' => 'x', 'en' => 'x'], 'price' => 100, 'period' => 'monthly'])->id, 'service_id' => Service::factory()->create()->id, 'quantity' => 1])],
    'customer memberships' => [fn () => tenantMembership()],
    'membership usages' => [fn () => MembershipUsage::query()->create(['customer_membership_id' => tenantMembership()->id, 'service_id' => Service::factory()->create()->id, 'type' => 'use', 'quantity' => 1, 'used_at' => now()])],
    'membership charges' => [fn () => MembershipCharge::query()->create(['customer_membership_id' => tenantMembership()->id, 'period_start' => '2027-01-01', 'period_end' => '2027-01-31', 'status' => 'paid', 'kind' => 'purchase'])],
    'hair history' => [fn () => HairHistory::query()->create(['customer_id' => Customer::query()->create(['name' => 'H', 'phone' => '+97455000081'])->id])],
    'photo consents' => [fn () => PhotoConsent::query()->create(['customer_id' => Customer::query()->create(['name' => 'P', 'phone' => '+97455000082'])->id, 'action' => 'granted', 'policy_version' => 'v1', 'channel' => 'app'])],
    'favourite styles' => [fn () => FavouriteStyle::query()->create(['customer_id' => Customer::query()->create(['name' => 'F', 'phone' => '+97455000083'])->id, 'haircut_style_id' => HaircutStyle::query()->create(['name' => ['ar' => 'x', 'en' => 'x'], 'kind' => 'hair', 'category' => 'other'])->id])],
    'hair history photos' => [function () {
        $customer = Customer::query()->create(['name' => 'Q', 'phone' => '+97455000084']);
        $history = HairHistory::query()->create(['customer_id' => $customer->id]);
        $consent = PhotoConsent::query()->create(['customer_id' => $customer->id, 'action' => 'granted', 'policy_version' => 'v1', 'channel' => 'app']);
        $media = new Media(['collection' => 'hair-history', 'disk' => 'media', 'path' => 'x.jpg', 'mime' => 'image/jpeg', 'size_bytes' => 1, 'visibility' => 'private', 'contains_pii' => true]);
        $media->save();

        return HairHistoryPhoto::query()->create(['hair_history_id' => $history->id, 'media_id' => $media->id, 'angle' => 'front', 'consent_id' => $consent->id]);
    }],
    'ai studio sessions' => [fn () => tenantStudioSession()],
    'ai generations' => [fn () => tenantGeneration()],
    'ai saved styles' => [fn () => AiSavedStyle::query()->create(['customer_id' => ($g = tenantGeneration())->customer_id, 'generation_id' => $g->id])],
    'ai recommendations' => [fn () => AiRecommendation::query()->create(['customer_id' => Customer::query()->create(['name' => 'R', 'phone' => '+97455000085'])->id, 'inputs' => [], 'outputs' => [], 'provider' => 'rules'])],
    'customer insights' => [fn () => CustomerInsight::query()->create(['customer_id' => Customer::query()->create(['name' => 'I', 'phone' => '+97455000086'])->id, 'visits_counted' => 3, 'typical_interval_days' => 21, 'last_visit_on' => '2027-01-01', 'predicted_next_visit_on' => '2027-01-22', 'computed_at' => now()])],
    'rebooking reminders' => [fn () => RebookingReminder::query()->create(['customer_id' => Customer::query()->create(['name' => 'R2', 'phone' => '+97455000087'])->id, 'predicted_for' => '2027-01-22', 'sent_at' => now()])],
    'queue entries' => [fn () => QueueEntry::query()->create(['branch_id' => Branch::query()->value('id'), 'customer_id' => Customer::query()->create(['name' => 'Q2', 'phone' => '+97455000088'])->id, 'service_ids' => [], 'position' => 1, 'duration_minutes' => 30, 'joined_at' => now(), 'source' => 'reception'])],
    'notification templates' => [fn () => NotificationTemplate::query()->create(['event_key' => 'booking.confirmed', 'channel' => 'push', 'locale' => 'en', 'body' => 'x'])],
    'notification logs' => [fn () => NotificationLog::query()->create(['notifiable_type' => 'customer', 'notifiable_id' => 1, 'event_key' => 'booking.confirmed', 'channel' => 'push', 'locale' => 'en', 'status' => 'queued', 'variables' => []])],
    'in-app notifications' => [fn () => InAppNotification::query()->create(['notifiable_type' => 'customer', 'notifiable_id' => 1, 'event_key' => 'booking.confirmed', 'title' => 't', 'body' => 'b', 'data' => []])],
    'communication consents' => [fn () => CommunicationConsent::query()->create(['customer_id' => Customer::query()->create(['name' => 'K', 'phone' => '+97455000089'])->id, 'channel' => 'whatsapp', 'scope' => 'all', 'action' => 'opt_in', 'source' => 'app'])],
    'whatsapp accounts' => [fn () => tenantWhatsApp()],
    'whatsapp templates' => [fn () => WhatsAppTemplate::query()->create(['whatsapp_account_id' => tenantWhatsApp()->id, 'name' => 'n', 'language' => 'en', 'category' => 'utility', 'status' => 'approved', 'components' => [], 'synced_at' => now()])],
    'whatsapp contacts' => [fn () => WhatsAppContact::query()->create(['customer_id' => Customer::query()->create(['name' => 'W', 'phone' => '+97455000090'])->id, 'wa_id' => '97455000090'])],
    'segments' => [fn () => Segment::query()->create(['name' => 'S', 'rules' => ['match' => 'all', 'rules' => []]])],
    'offer codes' => [fn () => OfferCode::query()->create(['code' => 'C'.random_int(1, 99999), 'calc' => 'fixed', 'value' => 100])],
    'automation rules' => [fn () => AutomationRule::query()->forceCreate(['type' => 'reactivation', 'name' => 'R', 'config' => [], 'blueprint' => ['channel' => 'push', 'content' => []], 'created_by' => User::query()->value('id')])],
    'campaigns' => [fn () => tenantCampaign()],
    'campaign recipients' => [fn () => CampaignRecipient::query()->create(['campaign_id' => tenantCampaign()->id, 'customer_id' => Customer::query()->create(['name' => 'CR', 'phone' => '+97455000091'])->id, 'status' => 'queued', 'token' => str()->random(32)])],
    'daily metrics' => [fn () => MetricDaily::query()->create(['date' => '2027-01-01', 'grain' => 'salon', 'currency' => 'QAR', 'computed_at' => now()])],
    'assistant conversations' => [fn () => tenantConversation()],
    'assistant messages' => [fn () => tenantConversation()->messages()->create(['role' => 'user', 'content' => 'Hi'])],
    'suppliers' => [fn () => Supplier::query()->create(['name' => 'S'])],
    'branch stock' => [fn () => BranchStock::query()->create(['branch_id' => Branch::query()->value('id'), 'product_id' => tenantProduct()->id])],
    'inventory movements' => [fn () => InventoryMovement::query()->create(['branch_id' => Branch::query()->value('id'), 'product_id' => tenantProduct()->id, 'type' => 'adjustment', 'quantity' => 1])],
    'purchase orders' => [fn () => tenantPurchaseOrder()],
    'purchase order items' => [fn () => tenantPurchaseOrder()->items()->create(['product_id' => tenantProduct()->id, 'qty_ordered' => 1, 'unit_cost' => 1])],
    'stocktakes' => [fn () => tenantStocktake()],
    'stocktake lines' => [fn () => tenantStocktake()->lines()->create(['product_id' => tenantProduct()->id, 'expected_qty' => 0])],
    'commission rules' => [fn () => CommissionRule::query()->create(['applies_to' => 'service', 'calc' => 'percent', 'value' => 1000, 'effective_from' => '2027-01-01', 'created_by' => User::query()->value('id')])],
    'commission statements' => [fn () => tenantStatement()],
    'commission deductions' => [fn () => CommissionDeduction::query()->create(['statement_id' => tenantStatement()->id, 'amount' => 1, 'reason' => 'r', 'created_by' => User::query()->value('id')])],
]);

function tenantProduct(): Product
{
    return Product::query()->create(['name' => ['ar' => 'م', 'en' => 'P'], 'sku' => 'P'.random_int(1, 999999), 'retail_price' => 100]);
}

function tenantPurchaseOrder(): PurchaseOrder
{
    return PurchaseOrder::query()->create(['branch_id' => Branch::query()->value('id'), 'supplier_id' => Supplier::query()->create(['name' => 'S'])->id, 'reference' => 'PO-'.random_int(1, 999999), 'currency' => 'QAR', 'created_by' => User::query()->value('id')]);
}

function tenantStocktake(): Stocktake
{
    return Stocktake::query()->create(['branch_id' => Branch::query()->value('id'), 'started_by' => User::query()->value('id')]);
}

function tenantStatement(): CommissionStatement
{
    $barber = Barber::factory()->create();

    return CommissionStatement::query()->create(['barber_id' => $barber->id, 'period_start' => '2027-01-01', 'period_end' => '2027-01-31', 'currency' => 'QAR']);
}

function tenantConversation(): AssistantConversation
{
    return AssistantConversation::query()->create(['user_id' => User::query()->value('id'), 'title' => 'T', 'locale' => 'en']);
}

function tenantCampaign(): Campaign
{
    return Campaign::query()->forceCreate(['name' => 'C', 'channel' => 'push', 'content' => [], 'status' => 'draft', 'created_by' => User::query()->value('id')]);
}

function tenantWhatsApp(): WhatsAppAccount
{
    return WhatsAppAccount::query()->create(['waba_id' => 'W'.random_int(1, 99999), 'phone_number_id' => 'P'.random_int(1, 999999), 'display_number' => '+974', 'credentials' => 'x']);
}

function tenantStudioSession(): StudioSession
{
    return StudioSession::query()->create(['customer_id' => Customer::query()->create(['name' => 'S', 'phone' => '+9745501'.random_int(1000, 9999)])->id, 'delete_after' => now()->addDays(30)]);
}

function tenantGeneration(): AiGeneration
{
    $session = tenantStudioSession();

    return AiGeneration::query()->create(['session_id' => $session->id, 'customer_id' => $session->customer_id, 'params' => ['length' => 'short']]);
}

function tenantMembership(): CustomerMembership
{
    $plan = MembershipPlan::query()->create(['name' => ['ar' => 'x', 'en' => 'x'], 'price' => 100, 'period' => 'monthly']);

    return CustomerMembership::query()->create(['customer_id' => Customer::query()->create(['name' => 'M', 'phone' => '+9745500'.random_int(1000, 9999)])->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_on' => '2027-01-01', 'period_starts_on' => '2027-01-01', 'ends_on' => '2027-01-31', 'renew_at' => '2027-02-01', 'price_snapshot' => 100, 'currency' => 'QAR']);
}

it('isolates', function (Closure $make) {
    ['salon' => $a] = $this->makeSalon('salon-a');
    ['salon' => $b] = $this->makeSalon('salon-b');

    $recordOfB = Tenancy::runAs($b, $make);
    $class = $recordOfB::class;

    Tenancy::runAs($a, function () use ($class, $recordOfB) {
        expect($class::query()->whereKey($recordOfB->getKey())->exists())->toBeFalse()
            ->and($class::query()->pluck('salon_id')->unique()->all())->each->toBe(Tenancy::id());

        if ($recordOfB->getRouteKeyName() === 'public_id') {
            expect($class::query()->where('public_id', $recordOfB->getAttribute('public_id'))->exists())->toBeFalse();
        }
    });
})->with('tenant models');

it('stores settings per salon', function () {
    ['salon' => $a] = $this->makeSalon('salon-a');
    ['salon' => $b] = $this->makeSalon('salon-b');

    Tenancy::runAs($a, fn () => Settings::set($a, 'booking.auto_confirm', false));

    expect(Tenancy::runAs($a, fn () => Settings::get($a, 'booking.auto_confirm', true)))->toBeFalse()
        ->and(Tenancy::runAs($b, fn () => Settings::get($b, 'booking.auto_confirm', true)))->toBeTrue();
});

it('gates features per salon and honours expiry', function () {
    ['salon' => $a] = $this->makeSalon('salon-a');
    ['salon' => $b] = $this->makeSalon('salon-b');

    Feature::enable($a, Feature::AI_STUDIO);
    expect(Feature::enabled($a, Feature::AI_STUDIO))->toBeTrue()
        ->and(Feature::enabled($b, Feature::AI_STUDIO))->toBeFalse();

    Tenancy::runAs($a, fn () => SalonFeature::query()->update(['expires_at' => now()->subMinute()]));
    expect(Feature::enabled($a, Feature::AI_STUDIO))->toBeFalse();
});

it('restores the dispatching salon inside queued jobs and fails closed without one', function () {
    ['salon' => $a] = $this->makeSalon('salon-a');
    $this->addBranch($a);
    config(['queue.default' => 'database']);

    Tenancy::runAs($a, function (): void {
        dispatch(new CountBranchesJob);
    });
    dispatch(new CountBranchesJob); // no salon

    $this->artisan('queue:work', ['--once' => true, '--stop-when-empty' => true]);
    expect(Cache::get('job.salon'))->toBe($a->getKey())
        ->and(Cache::get('job.branches'))->toBe(2)
        ->and(Tenancy::id())->toBeNull();

    Cache::flush();
    $this->artisan('queue:work', ['--once' => true, '--stop-when-empty' => true]);
    expect(Cache::get('job.branches'))->toBeNull()
        ->and(DB::table('failed_jobs')->count())->toBe(1);
});
