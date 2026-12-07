<?php

use App\Core\Features\Feature;
use App\Modules\Booking\Actions\CreateBooking;
use App\Modules\Booking\Enums\BookingSource;
use App\Modules\Pos\Actions\CompletePosOrder;
use App\Modules\Pos\Enums\ItemType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\BookingFixture;
use Tests\Support\PerksFixture;
use Tests\Support\PosFixture;
use Tests\Support\RowSynth;

/*
| Phase 15 audit (docs/audit/report.md, SEC-02). Salon A's owner — every permission — calls every
| dashboard and staff-API route that takes an id, with REAL ids of salon B's rows. Nothing may
| succeed or crash: only 403, 404, 410, 422 or 428. Rows the fixtures don't create are synthesised
| (Tests\Support\RowSynth), and salon B's rows must be byte-for-byte unchanged afterwards.
*/
const PARAM_TABLES = [
    'booking' => 'bookings', 'customer' => 'customers', 'invoice' => 'invoices', 'statement' => 'commission_statements',
    'order' => 'pos_orders', 'item' => 'pos_order_items', 'entry' => 'queue_entries', 'timeOff' => 'time_off_requests',
    'conversation' => 'assistant_conversations', 'message' => 'assistant_messages', 'barber' => 'barbers', 'branch' => 'branches',
    'shift' => 'cash_shifts', 'closure' => 'branch_closures', 'deduction' => 'commission_deductions', 'rule' => 'commission_rules',
    'po' => 'purchase_orders', 'stocktake' => 'stocktakes', 'supplier' => 'suppliers', 'program' => 'loyalty_programs',
    'campaign' => 'campaigns', 'segment' => 'segments', 'plan' => 'membership_plans', 'membership' => 'customer_memberships',
    'discount' => 'pos_order_discounts', 'product' => 'products', 'review' => 'booking_reviews', 'override' => 'barber_schedule_overrides',
    'addon' => 'service_addons', 'bundle' => 'service_bundles', 'category' => 'service_categories', 'service' => 'services',
    'invitation' => 'staff_invitations', 'code' => 'offer_codes', 'reward' => 'loyalty_rewards', 'history' => 'customer_hair_history', 'pass' => 'wallet_passes',
];

function salonBId(string $param, int $salonId): ?string
{
    $table = PARAM_TABLES[$param] ?? null;
    if ($table === null || ! Schema::hasTable($table)) {
        return null;
    }
    if (! Schema::hasColumn($table, 'salon_id')) {
        return null;
    }
    $id = RowSynth::ensure($table, $salonId); // a real row of salon B (synthesised when the fixtures made none)
    $col = Schema::hasColumn($table, 'public_id') ? 'public_id' : 'id';
    $v = $id === null ? null : DB::table($table)->where('id', $id)->value($col);

    return $v === null ? null : (string) $v;
}

it('never lets salon A reach salon B rows through any route', function () {
    $a = PosFixture::make($this, 'salon-a');
    $b = PerksFixture::make($this, 'salon-b');
    foreach ([$a->b->salon, $b->p->b->salon] as $s) {
        foreach (Feature::all() as $f) {
            Feature::enable($s, $f);
        }
    }
    // Salon B has real rows across modules.
    $b->p->openShift(0);
    $order = $b->p->order([[ItemType::Service, $b->p->b->haircut->public_id]]);
    $b->p->run(fn () => app(CompletePosOrder::class)($order, $b->p->owner(), [['method' => 'cash', 'amount' => (int) $order->refresh()->total_amount]]));
    $b->p->order([[ItemType::Product, $b->p->wax->public_id]]);
    $b->member($b->plan());
    $bb = $b->p->b;
    $bb->run(fn () => app(CreateBooking::class)($bb->branch, $bb->customer, $bb->haircut(), BookingFixture::at('10:00'),
        BookingSource::Dashboard, $bb->barberA, $bb->owner));
    $b->punchCard();

    $bId = (int) $b->p->b->salon->id;
    $owner = $a->owner();
    $staffA = $this->staffHeaders($owner, $a->b->salon);
    $dashboard = '{salon_slug}.'.config('smartbarber.domain');
    $checked = $bad = $uncovered = [];

    // Synthesize salon B rows for every mapped table first, then snapshot salon B's row counts.
    foreach (array_keys(PARAM_TABLES) as $p) {
        salonBId($p, $bId);
    }
    $hash = fn () => collect(PARAM_TABLES)->unique()->filter(fn ($t) => Schema::hasTable($t) && Schema::hasColumn($t, 'salon_id'))
        ->mapWithKeys(fn ($t) => [$t => md5((string) json_encode(DB::table($t)->where('salon_id', $bId)->orderBy('id')->get()))])->all();
    $beforeHash = $hash();

    foreach (Route::getRoutes()->getRoutes() as $r) {
        $uri = $r->uri();
        $isDashboard = ($r->getDomain() ?? '') === $dashboard;
        $isStaff = str_starts_with($uri, 'api/v1/staff/');
        if ((! $isDashboard && ! $isStaff) || ! preg_match_all('/\{(\w+)\??\}/', $uri, $m)) {
            continue;
        }
        $params = array_values(array_diff($m[1], ['salon_slug']));
        if ($params === [] || array_intersect($params, ['token', 'fcmToken', 'notification', 'member', 'kind', 'action']) !== [] && count(array_diff($params, ['action', 'kind'])) === 0) {
            continue;
        }
        if (str_starts_with($uri, 'settings/billing') || str_contains($uri, 'support-access') || str_contains($uri, 'invitations/{token}')) {
            continue; // billing: own tests (BillingIsolation); token routes are not id routes
        }
        $path = $uri;
        foreach ($params as $p) {
            $value = match ($p) {
                'action' => 'confirm', 'kind' => 'logo',
                default => salonBId($p, $bId),
            };
            if ($value === null) {
                $uncovered[$p] = true;

                continue 2;
            }
            $path = preg_replace('/\{'.$p.'\??\}/', $value, $path);
        }
        foreach (array_diff($r->methods(), ['HEAD']) as $method) {
            app('auth')->forgetGuards();
            $res = $isDashboard
                ? $this->actingAs($owner, 'web')->json($method, $this->salonUrl($a->b->salon, '/'.$path), [])
                : $this->json($method, '/'.$path, [], $staffA + ['Idempotency-Key' => (string) Str::uuid()]);
            $checked[] = "{$method} {$uri}";
            if (! in_array($res->status(), [403, 404, 410, 422, 428], true)) {
                $bad[] = $res->status()." {$method} {$uri}";
            }
        }
    }

    expect(count($checked))->toBeGreaterThan(60)
        ->and($bad)->toBe([])
        ->and($hash())->toBe($beforeHash); // salon B's rows are byte-for-byte unchanged
    // Every id type is covered except tokens, notifications (UUIDs, per user) and staff members.
    expect(array_diff(array_keys($uncovered), ['token', 'fcmToken', 'notification', 'member']))->toBe([]);
    file_put_contents(storage_path('logs/cross-salon-crawl.txt'), count($checked)." requests\nuncovered: ".implode(', ', array_keys($uncovered))."\n");
});
