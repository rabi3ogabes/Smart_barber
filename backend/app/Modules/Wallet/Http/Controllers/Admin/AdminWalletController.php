<?php

namespace App\Modules\Wallet\Http\Controllers\Admin;

use App\Core\Audit\AuditLogger;
use App\Core\Http\ApiResponse;
use App\Modules\Billing\Support\PlatformSettings;
use App\Modules\Wallet\Contracts\AppleWallet;
use App\Modules\Wallet\Contracts\GoogleWallet;
use App\Modules\Wallet\Models\WalletSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Super Admin → Wallet & nearby. Secrets are write-only: the page learns only whether each one is
 * set, never its value. Each provider has a "Test connection" that signs a pass / signs in to Google.
 */
final class AdminWalletController
{
    public const NEARBY_CEILING_RADIUS_M = 10000;

    public function show(): Response
    {
        $s = WalletSettings::current();

        return Inertia::render('Platform/Wallet', [
            'apple' => [
                'enabled' => $s->apple_enabled,
                'pass_type_id' => $s->apple_pass_type_id,
                'team_id' => $s->apple_team_id,
                'has_certificate' => filled($s->apple_certificate),
                'has_password' => filled($s->apple_certificate_password),
                'has_wwdr' => filled($s->apple_wwdr),
            ],
            'google' => [
                'enabled' => $s->google_enabled,
                'issuer_id' => $s->google_issuer_id,
                'client_email' => $s->google_service_account['client_email'] ?? null,
                'has_key' => filled($s->google_service_account['private_key'] ?? null),
            ],
            'lastCheck' => $s->last_check ?? (object) [],
            'nearby' => [
                'max_radius_m' => (int) PlatformSettings::get('nearby.max_radius_m'),
                'max_per_day' => (int) PlatformSettings::get('nearby.max_per_day'),
                'max_per_week' => (int) PlatformSettings::get('nearby.max_per_week'),
                'min_gap_hours' => (int) PlatformSettings::get('nearby.min_gap_hours'),
                'ceiling_radius_m' => self::NEARBY_CEILING_RADIUS_M,
            ],
            'stats' => [
                'cards' => DB::table('wallet_passes')->count(),
                'apple' => DB::table('wallet_passes')->whereNotNull('apple_added_at')->count(),
                'google' => DB::table('wallet_passes')->whereNotNull('google_added_at')->count(),
                'salons' => DB::table('wallet_card_designs')->where('is_active', true)->distinct()->count('salon_id'),
            ],
            'webServiceUrl' => rtrim((string) config('app.url'), '/').'/api/v1/wallet',
        ]);
    }

    public function apple(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'pass_type_id' => ['nullable', 'string', 'max:190', 'regex:/^pass\.[A-Za-z0-9.\-]+$/'],
            'team_id' => ['nullable', 'string', 'max:20', 'alpha_num'],
            'certificate' => ['nullable', 'file', 'max:64'],
            'certificate_password' => ['nullable', 'string', 'max:200'],
            'wwdr' => ['nullable', 'file', 'max:16'],
        ]);
        $s = WalletSettings::current();
        $s->fill(['apple_pass_type_id' => $data['pass_type_id'] ?? null, 'apple_team_id' => $data['team_id'] ?? null]);
        if ($request->hasFile('certificate')) {
            $p12 = (string) file_get_contents((string) $request->file('certificate')?->getRealPath());
            $password = (string) ($data['certificate_password'] ?? $s->apple_certificate_password ?? '');
            $certs = [];
            if (! openssl_pkcs12_read($p12, $certs, $password)) {
                throw ValidationException::withMessages(['certificate' => __('wallet.admin.certificate_invalid')]);
            }
            $s->apple_certificate = base64_encode($p12);
        }
        if (array_key_exists('certificate_password', $data) && $data['certificate_password'] !== null) {
            $s->apple_certificate_password = $data['certificate_password'];
        }
        if ($request->hasFile('wwdr')) {
            $raw = (string) file_get_contents((string) $request->file('wwdr')?->getRealPath());
            $pem = str_contains($raw, '-----BEGIN CERTIFICATE-----') ? $raw : "-----BEGIN CERTIFICATE-----\n".chunk_split(base64_encode($raw), 64, "\n")."-----END CERTIFICATE-----\n";
            if (openssl_x509_read($pem) === false) {
                throw ValidationException::withMessages(['wwdr' => __('wallet.admin.wwdr_invalid')]);
            }
            $s->apple_wwdr = $pem;
        }
        $s->apple_enabled = (bool) $data['enabled'] && filled($s->apple_pass_type_id) && filled($s->apple_team_id) && filled($s->apple_certificate);
        $s->save();
        AuditLogger::record('platform.wallet_apple_updated', $s, [], ['enabled' => $s->apple_enabled, 'pass_type_id' => $s->apple_pass_type_id], actor: $request->user('platform'));

        return back()->with('success', __('wallet.admin.saved'));
    }

    public function google(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'issuer_id' => ['nullable', 'string', 'max:40', 'regex:/^\d+$/'],
            'service_account' => ['nullable', 'string', 'max:10000'],
        ]);
        $s = WalletSettings::current();
        $s->google_issuer_id = $data['issuer_id'] ?? null;
        if (filled($data['service_account'] ?? null)) {
            $json = json_decode((string) $data['service_account'], true);
            if (! is_array($json) || ! is_string($json['client_email'] ?? null) || ! is_string($json['private_key'] ?? null) || openssl_pkey_get_private($json['private_key']) === false) {
                throw ValidationException::withMessages(['service_account' => __('wallet.admin.service_account_invalid')]);
            }
            $s->google_service_account = array_intersect_key($json, array_flip(['type', 'project_id', 'private_key_id', 'private_key', 'client_email', 'client_id', 'token_uri']));
        }
        $s->google_enabled = (bool) $data['enabled'] && filled($s->google_issuer_id) && filled($s->google_service_account['private_key'] ?? null);
        $s->save();
        AuditLogger::record('platform.wallet_google_updated', $s, [], ['enabled' => $s->google_enabled, 'issuer_id' => $s->google_issuer_id], actor: $request->user('platform'));

        return back()->with('success', __('wallet.admin.saved'));
    }

    public function test(string $provider, AppleWallet $apple, GoogleWallet $google): JsonResponse
    {
        $result = $provider === 'apple' ? $apple->check() : $google->check();
        $s = WalletSettings::current();
        if ($s->exists) {
            $s->last_check = [...($s->last_check ?? []), $provider => $result + ['at' => now()->toIso8601ZuluString()]];
            $s->save();
        }

        return ApiResponse::success($result);
    }

    public function nearby(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'max_radius_m' => ['required', 'integer', 'min:200', 'max:'.self::NEARBY_CEILING_RADIUS_M],
            'max_per_day' => ['required', 'integer', 'min:1', 'max:5'],
            'max_per_week' => ['required', 'integer', 'min:1', 'max:14'],
            'min_gap_hours' => ['required', 'integer', 'min:1', 'max:168'],
        ]);
        if ($data['max_per_week'] < $data['max_per_day']) {
            throw ValidationException::withMessages(['max_per_week' => __('wallet.admin.week_below_day')]);
        }
        foreach ($data as $key => $value) {
            PlatformSettings::set('nearby.'.$key, (int) $value);
        }
        AuditLogger::record('platform.nearby_caps_updated', null, [], $data, actor: $request->user('platform'));

        return back()->with('success', __('wallet.admin.saved'));
    }
}
