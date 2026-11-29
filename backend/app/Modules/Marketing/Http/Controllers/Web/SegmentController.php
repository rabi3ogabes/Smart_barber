<?php

namespace App\Modules\Marketing\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Modules\Marketing\Models\Segment;
use App\Modules\Marketing\Support\Reachability;
use App\Modules\Marketing\Support\SegmentRules;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Staff\Models\Barber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard → Marketing → Segments: the rule builder with a live count of matching customers
 * and how many each channel can legally reach.
 */
final class SegmentController
{
    public function index(Request $request): Response
    {
        $this->user($request);
        $locale = app()->getLocale();

        return Inertia::render('Marketing/Segments', CampaignController::options() + [
            'list' => Segment::query()->orderBy('name')->get()->map(fn (Segment $s) => ['id' => $s->public_id, 'name' => $s->name, 'rules' => $s->rules, 'count' => $s->cached_count, 'counted_at' => $s->counted_at?->toIso8601ZuluString()])->values(),
            'branches' => Branch::query()->get()->map(fn (Branch $b) => ['id' => $b->public_id, 'name' => $b->getTranslation('name', $locale)])->values(),
            'barbers' => Barber::query()->orderBy('sort_order')->get()->map(fn (Barber $b) => ['id' => $b->public_id, 'name' => $b->getTranslation('display_name', $locale)])->values(),
            'plans' => MembershipPlan::query()->get()->map(fn (MembershipPlan $p) => ['id' => $p->public_id, 'name' => $p->getTranslation('name', $locale)])->values(),
            'can' => CampaignController::can($this->user($request)),
        ]);
    }

    /** Live count while building: everyone matching, and who each channel can reach. */
    public function preview(Request $request): JsonResponse
    {
        $this->user($request);

        return ApiResponse::success(self::counts(SegmentRules::validate($request->input('rules'))));
    }

    public function store(Request $request): JsonResponse
    {
        $this->manager($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $rules = SegmentRules::validate($request->input('rules'));
        $s = Segment::query()->create(['name' => $data['name'], 'rules' => $rules, 'cached_count' => SegmentRules::query($rules)->count(), 'counted_at' => now()]);

        return ApiResponse::success(['id' => $s->public_id, 'name' => $s->name, 'rules' => $s->rules, 'count' => $s->cached_count], status: 201);
    }

    public function update(Request $request, string $segment): JsonResponse
    {
        $this->manager($request);
        $s = Segment::query()->where('public_id', $segment)->first() ?? throw new AppException(ErrorCode::NotFound);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $rules = SegmentRules::validate($request->input('rules'));
        $s->fill(['name' => $data['name'], 'rules' => $rules, 'cached_count' => SegmentRules::query($rules)->count(), 'counted_at' => now()])->save();

        return ApiResponse::success(['id' => $s->public_id, 'name' => $s->name, 'rules' => $s->rules, 'count' => $s->cached_count]);
    }

    public function destroy(Request $request, string $segment): JsonResponse
    {
        $this->manager($request);
        // Tenant-scoped lookup; an unknown (or another salon's) id is 404, never a silent success.
        Segment::query()->where('public_id', $segment)->firstOrFail()->delete();

        return ApiResponse::success(null);
    }

    /**
     * @param  array{match: string, rules: list<array{field: string, op: string, value: mixed}>}  $rules
     * @return array{count: int, reachable: array<string, int>}
     */
    public static function counts(array $rules): array
    {
        $reachable = [];
        foreach (['in_app', 'push', 'whatsapp', 'sms', 'email'] as $channel) {
            $reachable[$channel] = Reachability::scope(SegmentRules::query($rules), $channel)->count();
        }

        return ['count' => SegmentRules::query($rules)->count(), 'reachable' => $reachable];
    }

    private function manager(Request $request): void
    {
        abort_unless(Access::scope($this->user($request), 'segment.manage') !== null, 403);
    }

    private function user(Request $request): User
    {
        $u = $request->user();

        return $u instanceof User ? $u : throw new AppException(ErrorCode::Unauthenticated);
    }
}
