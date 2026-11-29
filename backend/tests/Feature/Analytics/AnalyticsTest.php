<?php

use App\Core\Authorization\PermissionCatalog as P;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Tenancy;
use App\Modules\Analytics\Actions\AggregateDay;
use App\Modules\Analytics\Actions\AggregateRange;
use App\Modules\Analytics\Models\MetricDaily;
use App\Modules\Analytics\Support\DateRange;
use App\Modules\Analytics\Support\KpiQuery;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Support\Selection;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Actions\RefundOrderItems;
use App\Modules\Pos\Enums\ItemType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\PosFixture;

/**
 * A day at the fixture salon (3 days ahead, Qatar time): three appointments (completed, no-show,
 * cancelled), two sales (one with a tip), one refund, loyalty points and a membership.
 *
 * @return array{0: PosFixture, 1: string}
 */
function anDay(object $test): array
{
    $f = PosFixture::make($test);
    $b = $f->b;
    $day = $b::day(3);
    $book = fn (string $time, $barber, $service) => $b->run(fn () => app(CreateBooking::class)($b->branch, $b->customer, new Selection([$service]), CarbonImmutable::parse("{$day} {$time}", 'Asia/Qatar'), BookingSource::Dashboard, $barber, null));
    $done = $book('10:00', $b->barberA, $b->haircut);
    $noShow = $book('11:00', $b->barberB, $b->haircut);
    $cancelled = $book('12:00', $b->barberA, $b->beard);
    $test->travelTo(CarbonImmutable::parse("{$day} 20:00", 'Asia/Qatar'));
    $b->run(function () use ($done, $noShow, $cancelled) {
        $done->forceFill(['status' => 'completed'])->save();
        $noShow->forceFill(['status' => 'no_show'])->save();
        $cancelled->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
    });

    $f->openShift(0);
    $sale = $f->order([[ItemType::Service, $b->haircut->public_id], [ItemType::Product, $f->wax->public_id], [ItemType::Tip, null, 1, 1000]]); // 60 + 45 + tip 10
    $f->run(fn () => app(CompletePosOrder::class)($sale, $f->owner(), [['method' => 'cash', 'amount' => 11500]]));
    $beard = $f->order([[ItemType::Service, $b->beard->public_id]]); // 40
    $f->run(fn () => app(CompletePosOrder::class)($beard, $f->owner(), [['method' => 'cash', 'amount' => 4000]]));
    $wax = $f->run(fn () => $sale->items()->where('type', 'product')->sole());
    $f->run(fn () => app(RefundOrderItems::class)($sale, $f->owner(), [['item' => $wax, 'quantity' => 1]], 'cash', 'damaged'));

    $salonId = $b->salon->id;
    $program = DB::table('loyalty_programs')->insertGetId(['public_id' => (string) Str::ulid(), 'salon_id' => $salonId, 'type' => 'points', 'name' => '{"en":"Points"}', 'rules' => '{}', 'created_at' => now(), 'updated_at' => now()]);
    foreach ([['earn', 60], ['earn', 40], ['redeem', -50]] as $i => [$type, $points]) {
        DB::table('loyalty_transactions')->insert(['salon_id' => $salonId, 'program_id' => $program, 'customer_id' => $b->customer->id, 'type' => $type, 'points' => $points, 'source_type' => 'test', 'source_id' => $i + 1, 'created_at' => now()]);
    }
    foreach ([['monthly', 30000], ['yearly', 120000]] as [$period, $price]) {
        $plan = DB::table('membership_plans')->insertGetId(['public_id' => (string) Str::ulid(), 'salon_id' => $salonId, 'name' => '{"en":"Plan"}', 'price' => $price, 'period' => $period, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('customer_memberships')->insert(['public_id' => (string) Str::ulid(), 'salon_id' => $salonId, 'customer_id' => $b->customer->id, 'plan_id' => $plan, 'status' => 'active',
            'starts_on' => $day, 'period_starts_on' => $day, 'ends_on' => CarbonImmutable::parse($day)->addMonth()->toDateString(), 'renew_at' => $day, 'price_snapshot' => $price, 'currency' => 'QAR', 'created_at' => now(), 'updated_at' => now()]);
    }

    return [$f, $day];
}

function anRow(PosFixture $f, string $grain, int $grainId, string $day): MetricDaily
{
    return $f->run(fn () => MetricDaily::query()->where('grain', $grain)->where('grain_id', $grainId)->where('date', $day)->sole());
}

it('aggregates a day exactly as the raw ledgers add up', function () {
    [$f, $day] = anDay($this);
    $b = $f->b;
    $rows = app(AggregateRange::class)($b->salon, DateRange::of($day, $day));

    // Raw truth, straight from the source tables.
    $raw = $f->run(fn () => [
        'revenue' => (int) DB::table('pos_order_items')->join('pos_orders', 'pos_orders.id', '=', 'pos_order_items.pos_order_id')
            ->where('pos_orders.salon_id', $b->salon->id)->whereNotNull('pos_orders.completed_at')->whereNotIn('pos_order_items.type', ['tip', 'due'])->sum('line_total'),
        'refunds' => (int) -DB::table('payments')->where('salon_id', $b->salon->id)->where('amount', '<', 0)->sum('amount'),
        'booked' => (int) Booking::query()->where('status', '!=', 'cancelled')->get()->sum(fn ($x) => $x->starts_at->diffInMinutes($x->ends_at)),
    ]);
    expect($raw)->toBe(['revenue' => 14500, 'refunds' => 4500, 'booked' => 60]);

    $salon = anRow($f, MetricDaily::SALON, 0, $day);
    expect($salon->only(['revenue_amount', 'tips_amount', 'refunds_amount', 'items_sold', 'bookings_total', 'bookings_completed', 'bookings_cancelled',
        'bookings_no_show', 'booked_minutes', 'available_minutes', 'customers_served', 'new_customers', 'returning_customers',
        'loyalty_points_issued', 'loyalty_points_redeemed', 'loyalty_redemptions', 'active_members', 'membership_mrr_amount']))->toBe([
            'revenue_amount' => $raw['revenue'], 'tips_amount' => 1000, 'refunds_amount' => $raw['refunds'], 'items_sold' => 3,
            'bookings_total' => 3, 'bookings_completed' => 1, 'bookings_cancelled' => 1, 'bookings_no_show' => 1,
            'booked_minutes' => $raw['booked'], 'available_minutes' => 900, // two barbers × (8 h − 30 min break)
            'customers_served' => 1, 'new_customers' => 1, 'returning_customers' => 0,
            'loyalty_points_issued' => 100, 'loyalty_points_redeemed' => 50, 'loyalty_redemptions' => 1,
            'active_members' => 2, 'membership_mrr_amount' => 30000 + 10000, // monthly + yearly ÷ 12
        ]);

    // The branch row equals the salon row for one branch; barbers and services add up to the sales.
    $branch = anRow($f, MetricDaily::BRANCH, $b->branch->id, $day);
    expect($branch->only(['revenue_amount', 'refunds_amount', 'bookings_total', 'booked_minutes', 'available_minutes']))
        ->toBe($salon->only(['revenue_amount', 'refunds_amount', 'bookings_total', 'booked_minutes', 'available_minutes']));
    $a = anRow($f, MetricDaily::BARBER, $b->barberA->id, $day);
    $bb = anRow($f, MetricDaily::BARBER, $b->barberB->id, $day);
    expect([$a->revenue_amount, $a->bookings_completed, $a->bookings_cancelled, $a->booked_minutes, $a->available_minutes, $a->customers_served])->toBe([10000, 1, 1, 30, 450, 1])
        ->and([$bb->revenue_amount, $bb->bookings_no_show, $bb->booked_minutes, $bb->available_minutes])->toBe([0, 1, 30, 450])
        ->and(anRow($f, MetricDaily::SERVICE, $b->haircut->id, $day)->only(['revenue_amount', 'items_sold']))->toBe(['revenue_amount' => 6000, 'items_sold' => 1])
        ->and(anRow($f, MetricDaily::SERVICE, $b->beard->id, $day)->only(['revenue_amount', 'items_sold']))->toBe(['revenue_amount' => 4000, 'items_sold' => 1]);

    // Rebuilding is idempotent.
    expect(app(AggregateRange::class)($b->salon, DateRange::of($day, $day)))->toBe($rows)
        ->and($f->run(fn () => MetricDaily::query()->count()))->toBe($rows);
});

it('reads KPIs from the aggregates: totals, rates, comparisons, series, rankings', function () {
    [$f, $day] = anDay($this);
    $b = $f->b;
    $range = DateRange::of(CarbonImmutable::parse($day)->subDays(6)->toDateString(), $day);
    app(AggregateRange::class)($b->salon, $range->previous());
    app(AggregateRange::class)($b->salon, $range);

    $k = $f->run(fn () => new KpiQuery($b->salon->fresh(), $range));
    $t = $f->run(fn () => $k->totals());
    expect([$t['revenue_amount'], $t['net_revenue_amount'], $t['utilisation_pct'], $t['no_show_rate_pct'], $t['average_sale_amount']])
        ->toBe([14500, 10000, round(60 * 100 / (900 * 7), 1), 50.0, 14500]) // 7 working days; 1 no-show of 2 due
        ->and($f->run(fn () => $k->compare(['revenue_amount']))['revenue_amount'])->toBe(['current' => 14500, 'previous' => 0, 'change_pct' => null])
        ->and($f->run(fn () => $k->series(['revenue_amount'])))->toHaveCount(7)
        ->and($f->run(fn () => $k->series(['revenue_amount']))[6])->toBe(['date' => $day, 'revenue_amount' => 14500])
        ->and($f->run(fn () => array_column($k->topServices('revenue'), 'revenue_amount')))->toBe([6000, 4000])
        ->and($f->run(fn () => $k->barbers())[0])->toMatchArray(['id' => $b->barberA->public_id, 'revenue_amount' => 10000, 'customers_served' => 1, 'commission_amount' => null])
        ->and($f->run(fn () => $k->loyalty()))->toBe(['points_issued' => 100, 'points_redeemed' => 50, 'punches_issued' => 0, 'redemptions' => 1])
        ->and($f->run(fn () => $k->memberships()))->toBe(['active_members' => 2, 'mrr_amount' => 40000, 'as_of' => $day]);

    // A barber's own view only has their numbers.
    $own = $f->run(fn () => (new KpiQuery($b->salon, $range, null, $b->barberB->id))->totals());
    expect([$own['revenue_amount'], $own['bookings_no_show'], $own['available_minutes']])->toBe([0, 1, 450 * 7]);

    // Inactive: served before, nothing in the last 45 days.
    $this->travelTo(CarbonImmutable::parse($day)->addDays(46));
    expect($f->run(fn () => $k->inactiveCount()))->toBe(1)->and($f->run(fn () => $k->inactiveCount(60)))->toBe(0);
});

it('counts a customer as new only on their first completed visit', function () {
    [$f, $day] = anDay($this);
    $b = $f->b;
    $next = CarbonImmutable::parse($day)->addDay();
    $this->travelBack();
    $later = $b->run(fn () => app(CreateBooking::class)($b->branch, $b->customer, $b->haircut(), CarbonImmutable::parse($next->toDateString().' 15:00', 'Asia/Qatar'), BookingSource::Dashboard, $b->barberA, null));
    $b->run(fn () => $later->forceFill(['status' => 'completed'])->save());
    app(AggregateRange::class)($b->salon, DateRange::of($day, $next->toDateString()));

    expect(anRow($f, MetricDaily::SALON, 0, $next->toDateString())->only(['customers_served', 'new_customers', 'returning_customers']))
        ->toBe(['customers_served' => 1, 'new_customers' => 0, 'returning_customers' => 1]);
});

it('never mixes salons: another salon’s sales stay out of this salon’s rows and queries', function () {
    [$f, $day] = anDay($this);
    $other = PosFixture::make($this, 'salon-b');
    $sale = $other->order([[ItemType::Service, $other->b->haircut->public_id]]);
    $other->openShift(0);
    $other->run(fn () => app(CompletePosOrder::class)($sale, $other->owner(), [['method' => 'cash', 'amount' => 6000]]));

    app(AggregateRange::class)($f->b->salon, DateRange::of($day, $day));
    app(AggregateRange::class)($other->b->salon, DateRange::of($day, $day));

    expect(anRow($f, MetricDaily::SALON, 0, $day)->revenue_amount)->toBe(14500)
        ->and(anRow($other, MetricDaily::SALON, 0, $day)->revenue_amount)->toBe(6000)
        ->and($f->run(fn () => (new KpiQuery($f->b->salon, DateRange::of($day, $day)))->totals()['revenue_amount']))->toBe(14500)
        ->and(Tenancy::bypass(fn () => MetricDaily::query()->distinct()->count('salon_id')))->toBe(2);
});

it('can run for a whole day range from the command', function () {
    [$f, $day] = anDay($this);
    $this->artisan('analytics:aggregate', ['--from' => $day, '--to' => $day, '--salon' => 'salon-a'])->assertSuccessful();
    expect(anRow($f, MetricDaily::SALON, 0, $day)->revenue_amount)->toBe(14500)
        ->and(app(AggregateDay::class) instanceof AggregateDay)->toBeTrue();
});

it('shows each role only what it may see on the dashboard, and exports CSV for those allowed', function () {
    [$f, $day] = anDay($this);
    $b = $f->b;
    app(AggregateRange::class)($b->salon, DateRange::of($day, $day));
    $url = fn (string $path) => $this->salonUrl($b->salon, $path);
    $q = "?range=custom&from={$day}&to={$day}";
    $member = function (string $role) use ($b) {
        $u = $this->memberOf($b->salon, $role, [$b->branch]);
        $this->enableTwoFactor($u);

        return $u;
    };

    // Owner: everything, with money.
    $this->actingAs($f->owner(), 'web')->get($url('/'.$q))->assertOk()->assertInertia(fn ($p) => $p->component('Dashboard')
        ->where('analytics.can.financial', true)->where('analytics.scope', 'salon')
        ->where('analytics.tiles.revenue.current.amount', 14500)->where('analytics.tiles.revenue.net.amount', 10000)
        ->where('analytics.tiles.bookings.current', 3)->where('analytics.tiles.memberships.mrr.amount', 40000)
        ->where('filters.from', $day)->has('analytics.charts.series', 1)->where('analytics.charts.series.0.revenue_amount', 14500));

    // Marketing manager: operational numbers, no money anywhere.
    $mm = $member(P::MARKETING_MANAGER);
    $page = $this->actingAs($mm, 'web')->get($url('/'.$q))->assertOk();
    $page->assertInertia(fn ($p) => $p->where('analytics.can.financial', false)->missing('analytics.tiles.revenue')->missing('analytics.tiles.memberships')
        ->missing('analytics.charts.series.0.revenue_amount')->where('analytics.tiles.bookings.current', 3)->missing('analytics.charts.barbers.0.revenue'));
    $this->get($url('/reports/export.csv'.$q))->assertForbidden();

    // Barber: their own numbers only.
    $barber = User::query()->findOrFail($b->barberB->user_id);
    $this->enableTwoFactor($barber);
    $this->actingAs($barber, 'web')->get($url('/'.$q))->assertOk()->assertInertia(fn ($p) => $p->where('analytics.scope', 'own')
        ->where('analytics.can.financial', false)->where('analytics.tiles.bookings.current', 1)->has('analytics.charts.barbers', 1)
        ->where('analytics.charts.barbers.0.id', $b->barberB->public_id));

    // Receptionist: no analytics at all — the home page says so instead of showing zeros.
    $this->actingAs($member(P::RECEPTIONIST), 'web')->get($url('/'.$q))->assertOk()->assertInertia(fn ($p) => $p->where('analytics.can.view', false)->missing('analytics.tiles'));
    $this->get($url('/reports'))->assertForbidden();

    // Accountant: money and the CSV.
    $csv = $this->actingAs($member(P::ACCOUNTANT), 'web')->get($url('/reports/export.csv'.$q))->assertOk();
    $lines = array_values(array_filter(explode("\n", str_replace("\u{FEFF}", '', $csv->streamedContent()))));
    expect($lines[0])->toStartWith('date,revenue_QAR,refunds_QAR,tips_QAR,bookings_total')
        ->and($lines[1])->toStartWith("{$day},145.00,45.00,10.00,3,1,1,1,60,900,1,1,0,6.7");
    $this->get($url('/reports'.$q))->assertOk()->assertInertia(fn ($p) => $p->component('Reports/Index')->has('services', 2)->where('services.0.revenue.amount', 6000));
});
