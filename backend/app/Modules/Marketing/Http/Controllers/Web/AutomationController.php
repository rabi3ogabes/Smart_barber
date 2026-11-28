<?php

namespace App\Modules\Marketing\Http\Controllers\Web;

use App\Core\Audit\AuditLogger;
use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Marketing\Models\AutomationRule;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\OfferCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard → Marketing → Automations: the reactivation rule ("inactive for N days"). Saving
 * clears its approval; it runs only after someone with campaign.approve approves it.
 */
final class AutomationController
{
    public function index(Request $request): Response
    {
        return Inertia::render('Marketing/Automations', [
            'rules' => AutomationRule::query()->latest('id')->get()->map(fn (AutomationRule $r) => self::present($r, $this->user($request)))->values(),
            'can' => CampaignController::can($this->user($request)),
        ] + CampaignController::options());
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->user($request);
        abort_unless(Access::scope($user, 'campaign.create') !== null, 403);
        $r = new AutomationRule(['type' => AutomationRule::REACTIVATION, 'created_by' => $user->id]);
        $this->fill($r, $request);
        $r->save();

        return ApiResponse::success(self::present($r, $user), status: 201);
    }

    public function update(Request $request, string $rule): JsonResponse
    {
        $user = $this->user($request);
        abort_unless(Access::scope($user, 'campaign.create') !== null, 403);
        $r = $this->find($rule);
        $this->fill($r, $request);
        $r->forceFill(['approved_by' => null, 'approved_at' => null])->save();

        return ApiResponse::success(self::present($r, $user));
    }

    public function approve(Request $request, string $rule): JsonResponse
    {
        $user = $this->user($request);
        if (Access::scope($user, 'campaign.approve') === null) {
            throw new AppException(ErrorCode::Forbidden);
        }
        $r = $this->find($rule);
        if ($r->created_by === $user->id && ! in_array(PermissionCatalog::OWNER, Access::roles($user), true)) {
            throw new AppException(ErrorCode::CampaignSelfApproval);
        }
        $r->forceFill(['approved_by' => $user->id, 'approved_at' => now()])->save();
        AuditLogger::record('automation.approved', $r, [], ['approved_by' => $user->id], $r->salon_id, $user);

        return ApiResponse::success(self::present($r, $user));
    }

    private function fill(AutomationRule $r, Request $request): void
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'inactive_days' => ['required', 'integer', 'min:14', 'max:365'],
            'repeat_days' => ['required', 'integer', 'min:14', 'max:365'],
            'channel' => ['required', Rule::in(Campaign::CHANNELS)],
            'content' => ['required', 'array'],
            'content.ar.title' => ['required_unless:channel,whatsapp', 'nullable', 'string', 'max:120'],
            'content.ar.body' => ['required_unless:channel,whatsapp', 'nullable', 'string', 'max:1000'],
            'content.en.title' => ['required_unless:channel,whatsapp', 'nullable', 'string', 'max:120'],
            'content.en.body' => ['required_unless:channel,whatsapp', 'nullable', 'string', 'max:1000'],
            'whatsapp_template' => ['required_if:channel,whatsapp', 'nullable', 'string', 'max:120'],
            'whatsapp_params' => ['nullable', 'array'],
            'offer_code' => ['nullable', 'string', 'size:26'],
            'is_active' => ['boolean'],
        ]);
        $r->fill([
            'name' => $d['name'],
            'config' => ['inactive_days' => (int) $d['inactive_days'], 'repeat_days' => (int) $d['repeat_days']],
            'blueprint' => [
                'channel' => $d['channel'],
                'content' => ['ar' => ['title' => (string) ($d['content']['ar']['title'] ?? ''), 'body' => (string) ($d['content']['ar']['body'] ?? '')], 'en' => ['title' => (string) ($d['content']['en']['title'] ?? ''), 'body' => (string) ($d['content']['en']['body'] ?? '')]],
                'whatsapp_template' => $d['whatsapp_template'] ?? null,
                'whatsapp_params' => $d['whatsapp_params'] ?? null,
                'offer_code_id' => empty($d['offer_code']) ? null : OfferCode::query()->where('public_id', $d['offer_code'])->value('id'),
            ],
            'is_active' => (bool) ($d['is_active'] ?? false),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function present(AutomationRule $r, User $viewer): array
    {
        $mayApprove = Access::scope($viewer, 'campaign.approve') !== null
            && ($r->created_by !== $viewer->id || in_array(PermissionCatalog::OWNER, Access::roles($viewer), true));

        return [
            'id' => $r->public_id,
            'name' => $r->name,
            'inactive_days' => $r->config['inactive_days'] ?? 45,
            'repeat_days' => $r->config['repeat_days'] ?? 90,
            'channel' => $r->blueprint['channel'],
            'content' => $r->blueprint['content'],
            'whatsapp_template' => $r->blueprint['whatsapp_template'] ?? null,
            'offer_code' => empty($r->blueprint['offer_code_id']) ? null : OfferCode::query()->whereKey($r->blueprint['offer_code_id'])->value('public_id'),
            'is_active' => $r->is_active,
            'approved' => $r->approved_by !== null,
            'can_approve' => $mayApprove && $r->approved_by === null,
            'last_run_at' => $r->last_run_at?->toIso8601ZuluString(),
            'campaigns' => Campaign::query()->where('automation_rule_id', $r->id)->count(),
        ];
    }

    private function find(string $id): AutomationRule
    {
        return AutomationRule::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }

    private function user(Request $request): User
    {
        $u = $request->user();

        return $u instanceof User ? $u : throw new AppException(ErrorCode::Unauthenticated);
    }
}
