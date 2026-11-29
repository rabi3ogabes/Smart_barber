<?php

namespace App\Modules\Pos\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Tenancy;
use App\Modules\Payment\Models\PaymentMethod;
use App\Modules\Payment\Support\Gateways;
use App\Modules\Payment\Support\PaymentMethods;
use App\Modules\Pos\Support\PosSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → POS & payments: which payment methods the salon accepts (payment_method.manage), the
 * discount approval threshold and barber checkout (salon.settings.update).
 */
final class PosSettingsController
{
    public function show(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $salon = Tenancy::current() ?? abort(404);
        $this->authorizeAny($user);

        return Inertia::render('Settings/Pos', [
            'methods' => PaymentMethods::for($salon)->map(fn (PaymentMethod $m) => ['code' => $m->code, 'name' => $m->getTranslations('name'), 'type' => $m->type->value, 'is_active' => $m->is_active])->values(),
            'gateway' => Gateways::default()?->name(),
            'discountThreshold' => PosSettings::discountThresholdBp($salon) / 100,
            'barberCheckout' => PosSettings::barberCheckout($salon),
            'can' => [
                'methods' => Access::scope($user, 'payment_method.manage') !== null,
                'settings' => Access::scope($user, 'salon.settings.update') !== null,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $salon = Tenancy::current() ?? abort(404);
        $this->authorizeAny($user);
        $data = $request->validate([
            'methods' => ['sometimes', 'array'],
            'methods.*' => ['boolean'],
            'discount_threshold' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'barber_checkout' => ['sometimes', 'boolean'],
        ]);
        if (isset($data['methods'])) {
            abort_if(Access::scope($user, 'payment_method.manage') === null, 403);
            foreach (PaymentMethods::for($salon) as $method) {
                if (array_key_exists($method->code, $data['methods'])) {
                    $active = (bool) $data['methods'][$method->code] && ($method->type->value !== 'online' || Gateways::default() !== null);
                    $method->forceFill(['is_active' => $active])->save();
                }
            }
        }
        if (array_key_exists('discount_threshold', $data) || array_key_exists('barber_checkout', $data)) {
            abort_if(Access::scope($user, 'salon.settings.update') === null, 403);
            if (array_key_exists('discount_threshold', $data)) {
                Settings::set($salon, PosSettings::DISCOUNT_THRESHOLD_KEY, (int) round(((float) $data['discount_threshold']) * 100));
            }
            if (array_key_exists('barber_checkout', $data)) {
                Settings::set($salon, PosSettings::BARBER_CHECKOUT_KEY, (bool) $data['barber_checkout']);
            }
        }

        return back()->with('success', __('ui.settings.saved'));
    }

    /** Payment methods and POS settings are for whoever manages either (Phase 15 audit: was visible to every member). */
    private function authorizeAny(User $user): void
    {
        abort_if(Access::scope($user, 'payment_method.manage') === null && Access::scope($user, 'salon.settings.view') === null, 403);
    }
}
