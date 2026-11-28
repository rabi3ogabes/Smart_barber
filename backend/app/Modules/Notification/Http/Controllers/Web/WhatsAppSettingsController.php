<?php

namespace App\Modules\Notification\Http\Controllers\Web;

use App\Core\Features\Feature;
use App\Core\Tenancy\Tenancy;
use App\Modules\Notification\Jobs\SyncWhatsAppTemplates;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Models\WhatsAppTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → WhatsApp (whatsapp.settings.manage, feature `whatsapp`): the salon's own sender on
 * the official WhatsApp Business Platform. The access token is write-only (stored encrypted,
 * never shown). Saving queues a template sync, which also activates the account.
 */
final class WhatsAppSettingsController
{
    public function show(): Response
    {
        $salon = Tenancy::current() ?? abort(404);
        $account = WhatsAppAccount::query()->first();

        return Inertia::render('Settings/WhatsApp', [
            'enabled' => Feature::enabled($salon, Feature::WHATSAPP),
            'account' => $account === null ? null : [
                'waba_id' => $account->waba_id,
                'phone_number_id' => $account->phone_number_id,
                'display_number' => $account->display_number,
                'status' => $account->status,
                'templates_synced_at' => $account->templates_synced_at?->toIso8601ZuluString(),
                'has_token' => $account->credentials !== '',
            ],
            'templates' => $account === null ? [] : WhatsAppTemplate::query()->where('whatsapp_account_id', $account->id)->orderBy('name')->get()
                ->map(fn (WhatsAppTemplate $t) => $t->only(['name', 'language', 'category', 'status', 'body_params']))->values(),
            'webhookUrl' => url('/api/v1/webhooks/whatsapp'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $existing = WhatsAppAccount::query()->first();
        $data = $request->validate([
            'waba_id' => ['required', 'string', 'max:64', 'regex:/^\d+$/'],
            'phone_number_id' => ['required', 'string', 'max:64', 'regex:/^\d+$/'],
            'display_number' => ['required', 'string', 'max:32'],
            'access_token' => [$existing === null ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);
        $account = $existing ?? new WhatsAppAccount(['provider' => 'cloud_api']);
        $account->fill([
            'waba_id' => $data['waba_id'],
            'phone_number_id' => $data['phone_number_id'],
            'display_number' => $data['display_number'],
            'status' => 'pending',
        ]);
        if (! empty($data['access_token'])) {
            $account->credentials = $data['access_token'];
        }
        $account->save();
        SyncWhatsAppTemplates::dispatch($account->id);

        return back()->with('success', __('ui.whatsapp.saved'));
    }

    public function sync(): RedirectResponse
    {
        $account = WhatsAppAccount::query()->firstOrFail();
        SyncWhatsAppTemplates::dispatch($account->id);

        return back()->with('success', __('ui.whatsapp.syncing'));
    }
}
