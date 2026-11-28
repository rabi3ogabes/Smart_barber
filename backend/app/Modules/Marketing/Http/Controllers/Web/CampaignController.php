<?php

namespace App\Modules\Marketing\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Modules\Catalog\Models\Service;
use App\Modules\Marketing\Actions\ManageCampaigns;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\OfferCode;
use App\Modules\Marketing\Models\Segment;
use App\Modules\Marketing\Support\CampaignPresenter;
use App\Modules\Marketing\Support\CampaignReport;
use App\Modules\Marketing\Support\SegmentRules;
use App\Modules\Notification\Models\WhatsAppTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard → Marketing → Campaigns: list, the editor (channel, words in AR and EN, optional
 * B variant, audience, offer code, schedule), the approval steps and the report.
 */
final class CampaignController
{
    public function __construct(private readonly ManageCampaigns $workflow) {}

    public function index(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('Marketing/Campaigns', [
            'campaigns' => Campaign::query()->latest('id')->limit(100)->get()->map(fn (Campaign $c) => CampaignPresenter::campaign($c) + ['report' => in_array($c->status, [Campaign::SENDING, Campaign::SENT], true) ? CampaignReport::for($c)['total'] : null])->values(),
            'can' => self::can($user),
        ]);
    }

    public function show(Request $request, string $campaign): Response
    {
        $user = $this->user($request);
        abort_unless(Access::scope($user, 'campaign.view') !== null, 403);
        $c = $this->find($campaign);

        return Inertia::render('Marketing/Campaign', [
            'campaign' => CampaignPresenter::campaign($c),
            'report' => in_array($c->status, [Campaign::SENDING, Campaign::SENT, Campaign::CANCELLED], true) ? CampaignReport::for($c) : null,
        ] + self::options() + ['can' => self::can($user) + ['approve_this' => self::can($user)['approve'] && $c->created_by !== $user->id || in_array('owner', Access::roles($user), true)]]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->user($request);
        abort_unless(self::can($user)['create'], 403);
        $c = new Campaign(['status' => Campaign::DRAFT, 'created_by' => $user->id]);
        $this->fill($c, $this->validated($request));
        $c->save();

        return ApiResponse::success(CampaignPresenter::campaign($c), status: 201);
    }

    public function update(Request $request, string $campaign): JsonResponse
    {
        $user = $this->user($request);
        abort_unless(self::can($user)['create'], 403);
        $c = $this->find($campaign);
        if (! $c->isEditable()) {
            throw new AppException(ErrorCode::CampaignInvalidTransition);
        }
        $this->fill($c, $this->validated($request));
        $c->save();

        return ApiResponse::success(CampaignPresenter::campaign($c));
    }

    public function transition(Request $request, string $campaign, string $action): JsonResponse
    {
        $user = $this->user($request);
        $c = $this->find($campaign);
        $c = match ($action) {
            'submit' => self::can($user)['create'] ? $this->workflow->submit($c, $user) : abort(403),
            'approve' => $this->workflow->approve($c, $user),
            'reject' => $this->workflow->reject($c, $user, (string) $request->validate(['reason' => ['required', 'string', 'min:3', 'max:190']])['reason']),
            'cancel' => self::can($user)['create'] || self::can($user)['approve'] ? $this->workflow->cancel($c, $user) : abort(403),
            default => abort(404),
        };

        return ApiResponse::success(CampaignPresenter::campaign($c));
    }

    public function report(Request $request, string $campaign): JsonResponse
    {
        abort_unless(Access::scope($this->user($request), 'campaign.view') !== null, 403);

        return ApiResponse::success(CampaignReport::for($this->find($campaign)));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $words = fn (string $p) => [
            "{$p}.ar.title" => ['nullable', 'string', 'max:120'], "{$p}.ar.body" => ['nullable', 'string', 'max:1000'],
            "{$p}.en.title" => ['nullable', 'string', 'max:120'], "{$p}.en.body" => ['nullable', 'string', 'max:1000'],
        ];

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', Rule::in(Campaign::CHANNELS)],
            'content' => ['nullable', 'array'],
            'variant_b' => ['nullable', 'array'],
            'whatsapp_template' => ['nullable', 'string', 'max:120'],
            'whatsapp_params' => ['nullable', 'array', 'max:10'],
            'whatsapp_params.*' => [Rule::in(['name', 'offer_code', 'salon_name', 'link'])],
            'segment' => ['nullable', 'string', 'size:26'],
            'rules' => ['nullable', 'array'],
            'offer_code' => ['nullable', 'string', 'size:26'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
            'frequency_cap_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'attribution_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ] + $words('content') + $words('variant_b'));
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private function fill(Campaign $c, array $d): void
    {
        $c->fill([
            'name' => $d['name'],
            'channel' => $d['channel'],
            'content' => self::words($d['content'] ?? []),
            'variant_b' => isset($d['variant_b']) && $d['variant_b'] !== [] ? self::words($d['variant_b']) : null,
            'whatsapp_template' => $d['whatsapp_template'] ?? null,
            'whatsapp_params' => $d['whatsapp_params'] ?? null,
            'segment_id' => empty($d['segment']) ? null : (Segment::query()->where('public_id', $d['segment'])->value('id') ?? throw new AppException(ErrorCode::NotFound)),
            'rules' => isset($d['rules']) ? SegmentRules::validate($d['rules']) : null,
            'offer_code_id' => empty($d['offer_code']) ? null : (OfferCode::query()->where('public_id', $d['offer_code'])->value('id') ?? throw new AppException(ErrorCode::NotFound)),
            'scheduled_at' => $d['scheduled_at'] ?? null,
            'frequency_cap_days' => $d['frequency_cap_days'] ?? 7,
            'attribution_days' => $d['attribution_days'] ?? 7,
        ]);
    }

    /**
     * @param  array<string, mixed>  $w
     * @return array<string, array{title: string, body: string}>
     */
    private static function words(array $w): array
    {
        $out = [];
        foreach (['ar', 'en'] as $l) {
            $out[$l] = ['title' => trim((string) ($w[$l]['title'] ?? '')), 'body' => trim((string) ($w[$l]['body'] ?? ''))];
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'segments' => Segment::query()->orderBy('name')->get()->map(fn (Segment $s) => ['id' => $s->public_id, 'name' => $s->name, 'count' => $s->cached_count])->values(),
            'offerCodes' => OfferCode::query()->where('is_active', true)->orderBy('code')->get()->map(fn (OfferCode $o) => ['id' => $o->public_id, 'code' => $o->code])->values(),
            'whatsappTemplates' => WhatsAppTemplate::query()->where('status', 'approved')->where('category', 'marketing')->orderBy('name')->get()
                ->map(fn (WhatsAppTemplate $t) => ['name' => $t->name, 'language' => $t->language, 'params' => $t->body_params])->values(),
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn (Service $s) => ['id' => $s->public_id, 'name' => $s->getTranslations('name')])->values(),
            'fields' => SegmentRules::FIELDS,
        ];
    }

    /**
     * @return array{create: bool, approve: bool, segments: bool, offers: bool}
     */
    public static function can(User $user): array
    {
        return [
            'create' => Access::scope($user, 'campaign.create') !== null,
            'approve' => Access::scope($user, 'campaign.approve') !== null,
            'segments' => Access::scope($user, 'segment.manage') !== null,
            'offers' => Access::scope($user, 'offer_code.manage') !== null,
        ];
    }

    private function find(string $id): Campaign
    {
        return Campaign::query()->where('public_id', $id)->first() ?? throw new AppException(ErrorCode::NotFound);
    }

    private function user(Request $request): User
    {
        $u = $request->user();

        return $u instanceof User ? $u : throw new AppException(ErrorCode::Unauthenticated);
    }
}
