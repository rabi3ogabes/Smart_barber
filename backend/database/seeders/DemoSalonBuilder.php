<?php

namespace Database\Seeders;

use App\Core\Authorization\PermissionCatalog;
use App\Core\Exceptions\AppException;
use App\Core\Features\Feature;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Actions\AddMember;
use App\Core\Tenancy\Actions\CreateSalon;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Actions\SubmitReview;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Models\BookingReview;
use App\Modules\Booking\Support\Selection;
use App\Modules\Catalog\Models\BarberService;
use App\Modules\Catalog\Models\BranchService;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Catalog\Models\ServiceBundle;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Customer\Actions\FindOrCreateCustomer;
use App\Modules\Customer\Models\Customer;
use App\Modules\HairHistory\Actions\RecordPhotoConsent;
use App\Modules\HairHistory\Models\HaircutStyle;
use App\Modules\HairHistory\Models\HairHistory;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Loyalty\Actions\AdjustBalance;
use App\Modules\Loyalty\Actions\SaveProgram;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Membership\Actions\SavePlan;
use App\Modules\Membership\Actions\SellAtPos;
use App\Modules\Payment\Support\PaymentMethods;
use App\Modules\Pos\Actions\AddOrderItem;
use App\Modules\Pos\Actions\CashShifts;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Actions\OpenOrder;
use App\Modules\Pos\Actions\RefundOrderItems;
use App\Modules\Pos\Enums\ItemType;
use App\Modules\Salon\Actions\SetOpeningHours;
use App\Modules\Staff\Actions\SetWeeklySchedule;
use App\Modules\Staff\Models\Barber;
use Carbon\CarbonImmutable;

/**
 * One demo salon: an owner, a branch manager, one branch with opening hours, two barbers with
 * weekly schedules and a break, and a service menu with a branch price, a senior-barber price,
 * add-ons and a bundle. Used by DatabaseSeeder (local demo) and by `smartbarber:demo-salon`
 * (a hosted demo, with random passwords).
 */
final class DemoSalonBuilder
{
    /**
     * @param  array{slug: string, ar: string, en: string, branch_ar: string, branch_en: string}  $s
     * @param  callable(string): string  $email  role key (owner, manager, barber, barber2) → email
     * @param  callable(): string  $password
     * @return list<array{role: string, name: string, email: string, password: string}>
     */
    public function build(array $s, callable $email, callable $password): array
    {
        $accounts = [];
        $user = function (string $role, string $name) use ($email, $password, &$accounts): User {
            $pw = $password();
            $u = User::query()->firstOrCreate(['email' => $email($role)], ['name' => $name, 'password' => $pw, 'locale' => 'ar']);
            if ($u->wasRecentlyCreated) {
                $accounts[] = ['role' => $role, 'name' => $name, 'email' => $u->email, 'password' => $pw];
            }

            return $u;
        };

        $owner = $user('owner', "Owner {$s['en']}");
        $salon = app(CreateSalon::class)(['ar' => $s['ar'], 'en' => $s['en']], $s['slug'], $owner, ['ar' => $s['branch_ar'], 'en' => $s['branch_en']]);
        $branch = Tenancy::runAs($salon, fn () => $salon->branches()->firstOrFail());

        $barber = $user('barber', "Barber {$s['en']}");
        app(AddMember::class)($salon, $barber, [PermissionCatalog::BARBER], [$branch]);
        $manager = $user('manager', "Manager {$s['en']}");
        app(AddMember::class)($salon, $manager, [PermissionCatalog::BRANCH_MANAGER], [$branch]);
        $barber2 = $user('barber2', "Second Barber {$s['en']}");
        app(AddMember::class)($salon, $barber2, [PermissionCatalog::BARBER], [$branch]);

        $this->seedSchedules($salon, $branch, [$barber, $barber2]);
        $this->seedCatalog($salon, $branch, $barber);
        $this->seedBookings($salon, $branch);
        $this->seedReviews($salon, $branch);
        $this->seedHairHistory($salon);
        $this->seedPerks($salon, $branch, $manager);
        $this->seedSales($salon, $branch, $manager);

        return $accounts;
    }

    /**
     * Branch open 10:00–23:00 (Friday 14:00–23:00). Barber 1 works 10–18, barber 2 works
     * 15–23 with Sunday off; both take a 30-minute break.
     *
     * @param  list<User>  $users
     */
    private function seedSchedules(Salon $salon, Branch $branch, array $users): void
    {
        Tenancy::runAs($salon, function () use ($branch, $users): void {
            $week = fn (string $start, string $end, array $skip = []) => collect(range(0, 6))
                ->mapWithKeys(fn (int $d) => [$d => in_array($d, $skip, true) ? [] : [['start' => $d === 5 && $start < '14:00' ? '14:00' : $start, 'end' => $end]]])
                ->all();

            app(SetOpeningHours::class)($branch, $week('10:00', '23:00'));

            foreach ($users as $i => $user) {
                $barber = Barber::query()->where('user_id', $user->id)->firstOrFail();
                $hours = $i === 0 ? $week('10:00', '18:00') : $week('15:00', '23:00', [0]);
                $breaks = $i === 0 ? $week('13:00', '13:30', [5]) : $week('19:00', '19:30', [0]);
                app(SetWeeklySchedule::class)($barber, $branch, $hours, $breaks);
            }
        });
    }

    /**
     * A realistic men's menu in QAR (minor units). Barber 1 is "senior" and charges more for a haircut.
     */
    private function seedCatalog(Salon $salon, Branch $branch, User $seniorUser): void
    {
        Tenancy::runAs($salon, function () use ($branch, $seniorUser): void {
            if (Service::query()->exists()) {
                return;
            }
            $cat = fn (string $ar, string $en, string $icon, int $order) => ServiceCategory::query()->create(['name' => ['ar' => $ar, 'en' => $en], 'icon' => $icon, 'sort_order' => $order]);
            $hair = $cat('الشعر', 'Hair', 'scissors', 0);
            $beard = $cat('اللحية والحلاقة', 'Beard & shave', 'sparkles', 1);
            $care = $cat('العناية', 'Grooming', 'droplet', 2);

            $svc = fn ($c, string $ar, string $en, int $price, int $minutes, int $buffer = 5, ?string $desc = null) => Service::query()->create([
                'category_id' => $c->id, 'name' => ['ar' => $ar, 'en' => $en], 'description' => $desc ? ['en' => $desc] : [],
                'base_price' => $price, 'duration_minutes' => $minutes, 'buffer_minutes' => $buffer,
            ]);
            $haircut = $svc($hair, 'قص شعر', 'Haircut', 6000, 30, 5, 'Consultation, cut, wash and style.');
            $fade = $svc($hair, 'تدريج (فيد)', 'Skin fade', 7000, 40);
            $kids = $svc($hair, 'قص شعر أطفال', 'Kids cut', 4000, 25);
            $trim = $svc($beard, 'تحديد اللحية', 'Beard trim', 4000, 20);
            $shave = $svc($beard, 'حلاقة بالموس والمنشفة الساخنة', 'Hot towel shave', 5000, 30, 10);
            $facial = $svc($care, 'تنظيف البشرة', 'Facial', 9000, 45, 10);

            $towel = ServiceAddon::query()->create(['name' => ['ar' => 'منشفة ساخنة', 'en' => 'Hot towel'], 'price' => 1500, 'extra_minutes' => 5]);
            $towel->syncServices([$trim->id, $haircut->id, $fade->id]);
            $mask = ServiceAddon::query()->create(['name' => ['ar' => 'قناع أسود', 'en' => 'Black mask'], 'price' => 2500, 'extra_minutes' => 10]);
            $mask->syncServices([$facial->id, $haircut->id]);

            $bundle = ServiceBundle::query()->create(['name' => ['ar' => 'قص ولحية', 'en' => 'Haircut + Beard'], 'price' => 8500]);
            $bundle->syncServices([$haircut->id, $trim->id]);

            BranchService::query()->create(['branch_id' => $branch->id, 'service_id' => $facial->id, 'price_override' => 9500]);

            foreach (Barber::query()->get() as $barber) {
                foreach ([$haircut, $fade, $kids, $trim, $shave] as $service) {
                    $senior = $barber->user_id === $seniorUser->id && $service->is($haircut);
                    BarberService::query()->create(['barber_id' => $barber->id, 'service_id' => $service->id, 'price_override' => $senior ? 8000 : null]);
                }
            }
        });
    }

    /**
     * A few customers and today's / tomorrow's appointments (Phase 4), booked through the real
     * engine so every rule applies. Times that do not fit the schedule are skipped.
     */
    private function seedBookings(Salon $salon, Branch $branch): void
    {
        Tenancy::runAs($salon, function () use ($branch): void {
            if (Booking::query()->exists()) {
                return;
            }
            $customers = collect([['Ahmed Al-Kuwari', '+97455100001'], ['Khalid Al-Mannai', '+97455100002'], ['Yousef Hassan', '+97455100003'], ['Faisal Al-Thani', '+97455100004'], ['Omar Saleh', '+97455100005']])
                ->map(fn ($c) => app(FindOrCreateCustomer::class)($c[1], $c[0]));
            $services = Service::query()->orderBy('id')->get()->keyBy(fn (Service $s): string => (string) $s->getTranslation('name', 'en'));
            $barbers = Barber::query()->orderBy('sort_order')->orderBy('id')->get();
            $plan = [
                [0, '16:00', 0, ['Haircut']], [0, '16:45', 1, ['Skin fade']], [0, '17:30', 2, ['Beard trim']],
                [0, '18:00', 3, ['Haircut', 'Beard trim']], [0, '19:00', 4, ['Hot towel shave']],
                [1, '15:00', 1, ['Skin fade']], [1, '16:00', 0, ['Kids cut']], [1, '20:00', 3, ['Haircut']],
            ];
            foreach ($plan as $i => [$day, $time, $customer, $names]) {
                $startsAt = CarbonImmutable::parse(now($branch->timezone)->addDays($day)->toDateString().' '.$time, $branch->timezone)->utc();
                if ($startsAt->isPast()) {
                    continue;
                }
                $selection = new Selection(array_values(array_filter(array_map(fn ($n) => $services->get($n), $names))));
                try {
                    app(CreateBooking::class)($branch, $customers[$customer], $selection, $startsAt, BookingSource::Dashboard, $barbers[$i % max(1, $barbers->count())] ?? null);
                } catch (AppException) {
                    // outside that barber's hours or taken: skip
                }
            }
        });
    }

    /**
     * Past visits with "Rate your visit" reviews (Phase 5), so the moderation page and barber
     * ratings have real rows. Visits are booked through the engine a week ahead, then moved into the
     * past and completed — demo data only.
     */
    private function seedReviews(Salon $salon, Branch $branch): void
    {
        Tenancy::runAs($salon, function () use ($branch): void {
            if (BookingReview::query()->exists()) {
                return;
            }
            $customers = Customer::query()->orderBy('id')->get();
            $haircut = Service::query()->get()->first(fn (Service $s) => $s->getTranslation('name', 'en') === 'Haircut');
            if ($customers->isEmpty() || $haircut === null) {
                return;
            }
            $reviews = [
                [5, 'Best fade in Doha. Yousef took his time and it shows.'],
                [4, 'Great cut, waited 10 minutes past my time.'],
                [5, null],
                [2, 'Rushed and the beard line was uneven.'],
            ];
            foreach ($reviews as $i => [$rating, $comment]) {
                $day = now($branch->timezone)->addDays(8 + $i)->toDateString();
                try {
                    $booking = app(CreateBooking::class)($branch, $customers[$i % $customers->count()], new Selection([$haircut]),
                        CarbonImmutable::parse($day.' 11:00', $branch->timezone)->utc(), BookingSource::Dashboard);
                } catch (AppException) {
                    continue;
                }
                $shift = 8 + $i + 3 * ($i + 1);
                $booking->forceFill([
                    'starts_at' => $booking->starts_at->subDays($shift),
                    'ends_at' => $booking->ends_at->subDays($shift),
                    'blocked_until' => $booking->blocked_until->subDays($shift),
                    'status' => BookingStatus::Completed,
                ])->save();
                app(SubmitReview::class)($booking, $rating, $comment);
            }
        });
    }

    /** Phase 8: style records for the past visits, and one customer's photo consent (no files). */
    private function seedHairHistory(Salon $salon): void
    {
        Tenancy::runAs($salon, function (): void {
            if (HairHistory::query()->exists()) {
                return;
            }
            $styles = HaircutStyle::query()->get()->keyBy(fn (HaircutStyle $s): string => (string) $s->getTranslation('name', 'en'));
            $looks = [
                ['Low fade', 'Short boxed beard', ['sides' => 1, 'top' => 4], 'Grow the top two more weeks before texturing.', 'Prefers scissors on top, no clippers.'],
                ['French crop', null, ['sides' => 2, 'top' => 3], 'Use the matte paste, not gel.', null],
                ['Skin fade', 'Stubble', ['sides' => 0, 'back' => 1], null, 'Sensitive skin on the neckline — use the trimmer gently.'],
            ];
            $bookings = Booking::query()->where('status', BookingStatus::Completed)->orderBy('starts_at')->get();
            foreach ($bookings->take(count($looks)) as $i => $booking) {
                [$hair, $beard, $guards, $visible, $private] = $looks[$i];
                HairHistory::query()->create([
                    'customer_id' => $booking->customer_id,
                    'booking_id' => $booking->id,
                    'barber_id' => $booking->barber_id,
                    'hair_style_id' => $styles->get($hair)?->id,
                    'beard_style_id' => $beard !== null ? $styles->get($beard)?->id : null,
                    'guard_numbers' => $guards,
                    'products_used' => ['Matte paste'],
                    'notes_visible' => $visible,
                    'notes_private' => $private,
                ]);
            }
            $first = $bookings->first();
            if ($first !== null) {
                app(RecordPhotoConsent::class)(Customer::query()->findOrFail($first->customer_id), true, 'staff_device');
            }
        });
    }

    /**
     * Products, an open cash shift and a few of today's sales through the real POS actions
     * (Phase 6), so the POS, invoices, shift and sales report have real numbers.
     */
    /** Phase 7: loyalty (punch card + points) and a membership plan with one member, sold at the POS. */
    private function seedPerks(Salon $salon, Branch $branch, User $owner): void
    {
        Feature::enable($salon, Feature::LOYALTY);
        Feature::enable($salon, Feature::MEMBERSHIP);
        Tenancy::runAs($salon, function () use ($salon, $branch, $owner): void {
            if (LoyaltyProgram::query()->exists()) {
                return;
            }
            PaymentMethods::for($salon);
            $haircut = Service::query()->get()->first(fn (Service $s) => $s->getTranslation('name', 'en') === 'Haircut');
            $customers = Customer::query()->orderBy('id')->get();
            if ($haircut === null || $customers->count() < 4) {
                return;
            }
            $card = app(SaveProgram::class)(null, [
                'type' => LoyaltyProgram::PUNCH_CARD, 'name' => ['ar' => 'اشترِ 5 واحصل على 1 مجاناً', 'en' => 'Buy 5, get 1 free'], 'is_active' => true,
                'rules' => ['required_count' => 5, 'eligible_service_ids' => [$haircut->id], 'reward_type' => 'free_service', 'reward_service_id' => $haircut->id, 'min_spend_amount' => 0, 'expiry_days' => 90],
            ]);
            app(SaveProgram::class)(null, [
                'type' => LoyaltyProgram::POINTS, 'name' => ['ar' => 'نقاط النخبة', 'en' => 'Elite points'], 'is_active' => true,
                'rules' => ['earn_per_unit' => 1, 'point_value' => 10, 'min_redeem' => 100, 'expiry_days' => 365],
            ]);
            app(AdjustBalance::class)($card, $customers[0], $owner, 0, 4, 'Stamps carried over from the paper card');

            $plan = app(SavePlan::class)(null, [
                'name' => ['ar' => 'عضوية الجنتلمان الشهرية', 'en' => 'Gentleman monthly'],
                'description' => ['ar' => 'قصّتان شهرياً وخصم 10٪ على كل ما سواهما.', 'en' => 'Two haircuts a month and 10% off everything else.'],
                'price' => 25000, 'period' => 'monthly', 'extras_discount_bp' => 1000, 'max_uses_per_day' => 1, 'max_pauses_per_term' => 1, 'max_pause_days' => 14,
                'is_active' => true, 'services' => [['service_id' => $haircut->id, 'quantity' => 2, 'fair_use_cap' => null]],
            ]);
            $order = app(OpenOrder::class)($branch, $owner, $customers[3]);
            app(SellAtPos::class)->plan($order, $plan);
            app(CompletePosOrder::class)($order->refresh(), $owner, [['method' => 'card', 'amount' => $order->refresh()->total_amount]]);
        });
    }

    private function seedSales(Salon $salon, Branch $branch, User $owner): void
    {
        Tenancy::runAs($salon, function () use ($salon, $branch, $owner): void {
            if (Product::query()->exists()) {
                return;
            }
            PaymentMethods::for($salon);
            $grooming = ProductCategory::query()->create(['name' => ['ar' => 'العناية', 'en' => 'Grooming'], 'sort_order' => 1]);
            $wax = Product::query()->create(['category_id' => $grooming->id, 'sku' => 'WAX-100', 'name' => ['ar' => 'شمع تصفيف', 'en' => 'Styling wax'], 'retail_price' => 6500]);
            Product::query()->create(['category_id' => $grooming->id, 'sku' => 'OIL-030', 'name' => ['ar' => 'زيت اللحية', 'en' => 'Beard oil'], 'retail_price' => 8500]);
            Product::query()->create(['category_id' => $grooming->id, 'sku' => 'SHP-250', 'name' => ['ar' => 'شامبو', 'en' => 'Shampoo'], 'retail_price' => 5500]);

            app(CashShifts::class)->open($branch, $owner, 20000, null);
            $customers = Customer::query()->orderBy('id')->get();
            $haircut = Service::query()->get()->first(fn (Service $s) => $s->getTranslation('name', 'en') === 'Haircut');
            $barber = Barber::query()->orderBy('sort_order')->orderBy('id')->first();
            if ($haircut === null || $customers->isEmpty()) {
                return;
            }
            $sell = function (int $i, callable $payments, bool $withWax = false, int $tip = 0) use ($branch, $owner, $customers, $haircut, $barber, $wax) {
                $order = app(OpenOrder::class)($branch, $owner, $customers[$i % $customers->count()]);
                app(AddOrderItem::class)($order, ItemType::Service, $haircut->public_id, 1, $barber);
                if ($withWax) {
                    app(AddOrderItem::class)($order, ItemType::Product, $wax->public_id, 1);
                }
                if ($tip > 0) {
                    app(AddOrderItem::class)($order, ItemType::Tip, null, 1, $barber, $tip);
                }
                $order->refresh();

                return app(CompletePosOrder::class)($order, $owner, $payments($order->total_amount));
            };
            $sell(0, fn (int $t) => [['method' => 'cash', 'amount' => $t, 'tendered' => (int) (ceil($t / 10000) * 10000)]], true);
            $sell(1, fn (int $t) => [['method' => 'card', 'amount' => $t]], false, 1000);
            $split = $sell(2, fn (int $t) => [['method' => 'card', 'amount' => intdiv($t, 2)], ['method' => 'cash', 'amount' => $t - intdiv($t, 2)]], true);
            $item = $split->items()->where('type', 'product')->first();
            if ($item !== null) {
                app(RefundOrderItems::class)($split, $owner, [['item' => $item, 'quantity' => 1]], 'cash', 'Product returned unopened');
            }
        });
    }
}
