<?php

namespace App\Modules\Wallet\Http\Controllers\Public;

use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Contracts\GoogleWallet;
use App\Modules\Wallet\Models\WalletPass;
use App\Modules\Wallet\Support\CardImages;
use App\Modules\Wallet\Support\PassView;
use App\Modules\Wallet\Support\WalletAccess;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * `/w/{token}` — the customer's card on any phone: the live web card (stamps, visits, reward, QR
 * and desk code) with "Add to Apple Wallet" / "Add to Google Wallet". The 40-character token is the
 * only key; nothing else about the customer is exposed in the URL.
 */
final class PublicCardController
{
    public function show(Request $request, string $token, AppleWallet $apple, GoogleWallet $google): Response
    {
        return $this->inPass($token, function (WalletPass $pass) use ($request, $apple, $google) {
            $locale = in_array($request->query('lang'), ['ar', 'en'], true) ? (string) $request->query('lang') : null;
            $view = PassView::for($pass, $locale);
            app()->setLocale($view->locale);
            $pass->forceFill(['last_viewed_at' => now()])->saveQuietly();

            return response()->view('wallet.card', [
                'v' => $view,
                'apple' => $apple->enabled(),
                'google' => $google->enabled(),
                'qr' => $this->qrSvg($pass->url()),
            ])->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
        });
    }

    public function apple(string $token, AppleWallet $apple): Response
    {
        return $this->inPass($token, function (WalletPass $pass) use ($apple) {
            abort_unless($apple->enabled(), 404);
            $bytes = $apple->build($pass);
            if ($pass->apple_added_at === null) {
                $pass->forceFill(['apple_added_at' => now()])->saveQuietly();
            }

            return response($bytes, 200, [
                'Content-Type' => 'application/vnd.apple.pkpass',
                'Content-Disposition' => 'attachment; filename="card.pkpass"',
                'Cache-Control' => 'no-store',
            ]);
        });
    }

    public function google(string $token, GoogleWallet $google): RedirectResponse
    {
        /** @var RedirectResponse */
        return $this->inPass($token, function (WalletPass $pass) use ($google) {
            abort_unless($google->enabled(), 404);
            $url = $google->saveUrl($pass);
            if ($pass->google_added_at === null) {
                $pass->forceFill(['google_added_at' => now()])->saveQuietly();
            }

            return redirect()->away($url);
        });
    }

    public function strip(Request $request, string $token, CardImages $images): Response
    {
        return $this->inPass($token, function (WalletPass $pass) use ($request, $images) {
            $v = PassView::for($pass);
            [$w, $h] = $request->query('for') === 'google' ? [1032, 336] : [750, 246];

            return response($images->strip($v->design, $v->stamps, $v->required, $w, $h), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=300']);
        });
    }

    public function icon(string $token, CardImages $images): Response
    {
        return $this->inPass($token, function (WalletPass $pass) use ($images) {
            $v = PassView::for($pass);

            return response($images->icon($v->design, $v->salon, 660), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=3600']);
        });
    }

    /**
     * @template T
     *
     * @param  callable(WalletPass): T  $work
     * @return T
     */
    private function inPass(string $token, callable $work): mixed
    {
        $pass = Tenancy::bypass(fn () => WalletPass::query()->where('token', $token)->first());
        abort_if($pass === null, 404);
        $salon = Salon::query()->find($pass->salon_id);
        abort_if($salon === null || $salon->status === Salon::STATUS_CLOSED, 404);

        return Tenancy::runAs($salon, function () use ($pass, $work) {
            abort_unless(WalletAccess::enabled(), 404);

            return $work($pass);
        });
    }

    private function qrSvg(string $text): string
    {
        try {
            return (new Writer(new ImageRenderer(new RendererStyle(220, 0), new SvgImageBackEnd)))->writeString($text);
        } catch (Throwable) {
            return '';
        }
    }
}
