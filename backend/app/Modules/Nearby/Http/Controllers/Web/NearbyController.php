<?php

namespace App\Modules\Nearby\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Features\Feature;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Support\AddonOffer;
use App\Modules\Nearby\Actions\SaveNearby;
use App\Modules\Nearby\Models\NearbyConsent;
use App\Modules\Nearby\Models\NearbyEvent;
use App\Modules\Nearby\Models\NearbySettings;
use App\Modules\Nearby\Models\NearbyZone;
use App\Modules\Nearby\Support\NearbyLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard → Nearby alerts: per-branch zones (map pin, radius, ar/en message, hours), the salon's
 * limits inside the platform ceilings, and what happened (sent, skipped and why, opened, booked).
 */
final class NearbyController
{
    public function index(Request $request): Response
    {
        $user = $this->user($request);
        abort_if(Access::scope($user, 'nearby.manage') === null && Access::scope($user, 'loyalty.view') === null, 403);
        $salonId = (int) Tenancy::id();
        $unlocked = Feature::enabled($salonId, Feature::NEARBY_ALERTS);
        $days = in_array((int) $request->query('days', 30), [7, 30, 90], true) ? (int) $request->query('days', 30) : 30;
        $zones = NearbyZone::query()->get()->keyBy('branch_id');
        $settings = NearbySettings::current();

        return Inertia::render('Nearby/Index', [
            'locked' => ! $unlocked,
            'offer' => $unlocked ? null : AddonOffer::for(Feature::NEARBY_ALERTS, $user),
            'caps' => NearbyLimits::platform() + ['min_radius_m' => NearbyLimits::MIN_RADIUS_M],
            'settings' => $settings->only(['enabled', 'max_per_day', 'max_per_week', 'min_gap_hours', 'skip_if_booked_today', 'skip_if_visited_days']),
            'branches' => Branch::query()->orderBy('sort_order')->orderBy('id')->get()->map(function (Branch $b) use ($zones) {
                /** @var NearbyZone|null $z */
                $z = $zones->get($b->id);

                return [
                    'id' => $b->public_id,
                    'name' => $b->getTranslations('name'),
                    'address' => $b->address,
                    'lat' => $b->lat !== null ? (float) $b->lat : null,
                    'lng' => $b->lng !== null ? (float) $b->lng : null,
                    'timezone' => $b->timezone,
                    'zone' => $z === null ? null : [
                        'id' => $z->public_id, 'is_active' => $z->is_active, 'lat' => (float) $z->lat, 'lng' => (float) $z->lng,
                        'radius_m' => $z->radius_m, 'title' => (object) $z->title, 'body' => (object) $z->body,
                        'active_from' => substr($z->active_from, 0, 5), 'active_until' => substr($z->active_until, 0, 5),
                    ],
                ];
            })->values(),
            'report' => $unlocked ? $this->report($days) : null,
            'days' => $days,
            'can' => ['manage' => Access::scope($user, 'nearby.manage') !== null],
        ]);
    }

    public function settings(Request $request, SaveNearby $save): RedirectResponse
    {
        $this->authorize($request);
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'max_per_day' => ['required', 'integer', 'min:1', 'max:5'],
            'max_per_week' => ['required', 'integer', 'min:1', 'max:14'],
            'min_gap_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'skip_if_booked_today' => ['required', 'boolean'],
            'skip_if_visited_days' => ['required', 'integer', 'min:0', 'max:30'],
        ]);
        $save->settings($data);

        return back()->with('success', __('nearby.saved'));
    }

    public function zone(Request $request, string $branch, SaveNearby $save): RedirectResponse
    {
        $this->authorize($request);
        $model = Branch::query()->where('public_id', $branch)->firstOrFail();
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_m' => ['required', 'integer'],
            'title' => ['required', 'array'],
            'title.en' => ['nullable', 'string', 'max:60', 'required_without:title.ar'],
            'title.ar' => ['nullable', 'string', 'max:60', 'required_without:title.en'],
            'body' => ['required', 'array'],
            'body.en' => ['nullable', 'string', 'max:160', 'required_without:body.ar'],
            'body.ar' => ['nullable', 'string', 'max:160', 'required_without:body.en'],
            'active_from' => ['required', 'date_format:H:i'],
            'active_until' => ['required', 'date_format:H:i'],
            'is_active' => ['required', 'boolean'],
        ]);
        $save->zone($model, [
            'lat' => (float) $data['lat'], 'lng' => (float) $data['lng'], 'radius_m' => (int) $data['radius_m'],
            'title' => $data['title'], 'body' => $data['body'],
            'active_from' => $data['active_from'].':00', 'active_until' => $data['active_until'].':00', 'is_active' => (bool) $data['is_active'],
        ]);

        return back()->with('success', __('nearby.saved'));
    }

    /** @return array<string, mixed> */
    private function report(int $days): array
    {
        $since = now()->subDays($days);
        $base = NearbyEvent::query()->where('entered_at', '>=', $since);
        $sent = (clone $base)->where('decision', NearbyEvent::SENT);
        $reasons = (clone $base)->where('decision', NearbyEvent::SKIPPED)->select('reason', DB::raw('count(*) as n'))->groupBy('reason')->pluck('n', 'reason');
        $daily = (clone $base)->selectRaw('DATE(entered_at) as d, SUM(decision = ?) as sent, COUNT(*) as entries', [NearbyEvent::SENT])
            ->groupBy('d')->orderBy('d')->get()->map(fn ($r) => ['date' => (string) $r->getAttribute('d'), 'sent' => (int) $r->getAttribute('sent'), 'entries' => (int) $r->getAttribute('entries')]);

        return [
            'entries' => (clone $base)->count(),
            'sent' => (clone $sent)->count(),
            'opened' => (clone $sent)->whereNotNull('opened_at')->count(),
            'bookings' => (clone $sent)->whereNotNull('booking_id')->count(),
            'skipped' => $reasons->map(fn ($n) => (int) $n),
            'opted_in' => NearbyConsent::query()->where('granted', true)->count(),
            'daily' => $daily->values(),
        ];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function authorize(Request $request): void
    {
        abort_unless(Feature::enabled((int) Tenancy::id(), Feature::NEARBY_ALERTS) && Access::scope($this->user($request), 'nearby.manage') !== null, 403);
    }
}
