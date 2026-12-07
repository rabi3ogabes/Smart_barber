<?php

namespace App\Modules\Wallet\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Features\Feature;
use App\Core\Http\ApiResponse;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Tenancy;
use App\Modules\Billing\Support\AddonOffer;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Wallet\Actions\IssuePass;
use App\Modules\Wallet\Actions\SaveCardDesign;
use App\Modules\Wallet\Actions\StampVisit;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Contracts\GoogleWallet;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Support\CardDesign;
use App\Modules\Wallet\Support\CardImages;
use App\Modules\Wallet\Support\PassView;
use App\Modules\Wallet\Support\StampIcons;
use App\Modules\Wallet\Support\WalletAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard → Wallet cards: the card designer (live preview, presets, icons, colours, ar/en text),
 * the desk scan (find a card by QR or code, stamp a visit) and adoption figures. Without the add-on
 * the page shows the unlock offer instead.
 */
final class WalletController
{
    public function index(Request $request, AppleWallet $apple, GoogleWallet $google): Response
    {
        $user = $this->user($request);
        abort_if(Access::scope($user, 'loyalty.view') === null, 403);
        $salonId = (int) Tenancy::id();
        $unlocked = Feature::enabled($salonId, Feature::WALLET_CARDS);
        $loyalty = Feature::enabled($salonId, Feature::LOYALTY);
        $programs = $unlocked && $loyalty ? LoyaltyProgram::query()->where('type', LoyaltyProgram::PUNCH_CARD)->orderByDesc('is_active')->orderBy('id')->get() : collect();
        $designs = WalletCardDesign::query()->whereIn('program_id', $programs->pluck('id'))->get()->keyBy('program_id');
        $since = now()->subDays(30);

        return Inertia::render('Wallet/Index', [
            'locked' => ! $unlocked,
            'offer' => $unlocked ? null : AddonOffer::for(Feature::WALLET_CARDS, $user),
            'loyaltyOn' => $loyalty,
            'programs' => $programs->map(function (LoyaltyProgram $p) use ($designs) {
                /** @var WalletCardDesign|null $d */
                $d = $designs->get($p->id);

                return [
                    'id' => $p->public_id,
                    'name' => $p->getTranslations('name'),
                    'is_active' => $p->is_active,
                    'required' => $p->punchCard()->requiredCount,
                    'reward_label' => ['en' => PassView::rewardLabel($p->punchCard(), 'en', (string) Tenancy::current()?->currency), 'ar' => PassView::rewardLabel($p->punchCard(), 'ar', (string) Tenancy::current()?->currency)],
                    'design' => CardDesign::normalize($d?->design),
                    'terms' => $d->terms ?? (object) [],
                    'card_active' => $d !== null && $d->is_active,
                    'saved' => $d !== null,
                ];
            })->values(),
            'presets' => CardDesign::PRESETS,
            'icons' => StampIcons::catalog(),
            'logoUrl' => '/wallet/logo',
            'salonName' => Tenancy::current()?->getTranslations('name'),
            'providers' => ['apple' => $apple->enabled(), 'google' => $google->enabled()],
            'stats' => $unlocked ? [
                'cards' => WalletPass::query()->count(),
                'apple' => WalletPass::query()->whereNotNull('apple_added_at')->count(),
                'google' => WalletPass::query()->whereNotNull('google_added_at')->count(),
                'desk_stamps_30d' => LoyaltyTransaction::query()->where('type', 'earn')->where('reason', 'desk_scan')->where('created_at', '>=', $since)->count(),
                'new_30d' => WalletPass::query()->where('created_at', '>=', $since)->count(),
            ] : null,
            'can' => [
                'manage' => Access::scope($user, 'loyalty.manage') !== null,
                'stamp' => Access::scope($user, 'wallet.stamp') !== null,
            ],
        ]);
    }

    public function save(Request $request, string $program, SaveCardDesign $save): RedirectResponse
    {
        $this->authorizeManage($request);
        $model = LoyaltyProgram::query()->where('public_id', $program)->firstOrFail();
        $data = $request->validate([
            'design' => ['required', 'array'],
            'terms' => ['nullable', 'array'],
            'terms.en' => ['nullable', 'string', 'max:600'],
            'terms.ar' => ['nullable', 'string', 'max:600'],
            'is_active' => ['required', 'boolean'],
        ]);
        $save($model, $data['design'], $data['terms'] ?? [], (bool) $data['is_active']);

        return back()->with('success', __('wallet.saved'));
    }

    /** A card logo: re-encoded to PNG (metadata dropped), stored privately, served through /wallet/logo. */
    public function logo(Request $request, CardImages $images): JsonResponse
    {
        $this->authorizeManage($request);
        $request->validate(['logo' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048']]);
        $png = $images->sanitizeLogo((string) file_get_contents((string) $request->file('logo')?->getRealPath()));
        if ($png === null) {
            throw new AppException(ErrorCode::ValidationFailed);
        }
        $path = 'wallet/'.Tenancy::id().'/logo-'.Str::lower(Str::random(12)).'.png';
        Storage::disk((string) config('filesystems.default'))->put($path, $png);

        return ApiResponse::success(['path' => $path, 'url' => '/wallet/logo?path='.urlencode($path)]);
    }

    /** Serves a logo of this salon only (the path must sit under wallet/{salon}/). */
    public function showLogo(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $path = (string) $request->query('path');
        abort_unless(preg_match('#^wallet/'.Tenancy::id().'/logo-[a-z0-9]{12}\.png$#', $path) === 1, 404);
        $disk = Storage::disk((string) config('filesystems.default'));
        abort_unless($disk->exists($path), 404);

        return response((string) $disk->get($path), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=86400']);
    }

    /** Desk scan: a card URL from the QR, or the code typed from the card. */
    public function scan(Request $request): JsonResponse
    {
        $this->authorizeStamp($request);
        $data = $request->validate(['code' => ['required', 'string', 'max:200']]);
        $pass = IssuePass::findByInput($data['code']) ?? throw new AppException(ErrorCode::NotFound);

        return ApiResponse::success(PassView::for($pass, app()->getLocale())->toArray());
    }

    public function stamp(Request $request, string $pass, StampVisit $stamp): JsonResponse
    {
        $user = $this->authorizeStamp($request);
        $model = WalletPass::query()->where('public_id', $pass)->firstOrFail();
        $stamp($model, $user);

        return ApiResponse::success(PassView::for($model->refresh(), app()->getLocale())->toArray());
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless(WalletAccess::enabled() && Access::scope($this->user($request), 'loyalty.manage') !== null, 403);
    }

    private function authorizeStamp(Request $request): User
    {
        $user = $this->user($request);
        abort_unless(WalletAccess::enabled() && Access::scope($user, 'wallet.stamp') !== null, 403);

        return $user;
    }
}
