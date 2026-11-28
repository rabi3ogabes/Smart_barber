<?php

namespace App\Modules\AiStudio\Http\Controllers\Web;

use App\Core\Settings\Settings;
use App\Core\Tenancy\Tenancy;
use App\Modules\AiStudio\Models\Generation;
use App\Modules\AiStudio\Support\StudioLimits;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * AI Hair Studio for the salon (ai_studio.manage, feature `ai_studio`): the per-customer daily
 * limit, how long original photos are kept, and this month's try-ons against the plan's limit.
 * Every figure is a database count (rule 10).
 */
final class StudioSettingsController
{
    public function show(): Response
    {
        $salon = Tenancy::current() ?? abort(404);
        $month = CarbonImmutable::now($salon->timezone ?: 'Asia/Qatar')->startOfMonth()->utc();
        $counts = Generation::query()->where('created_at', '>=', $month)
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return Inertia::render('AiStudio/Settings', [
            'dailyPerCustomer' => StudioLimits::dailyPerCustomer($salon),
            'retentionDays' => StudioLimits::retentionDays($salon),
            'month' => [
                'limit' => StudioLimits::monthlyPerSalon($salon),
                'succeeded' => (int) ($counts[Generation::SUCCEEDED] ?? 0),
                'failed' => (int) ($counts[Generation::FAILED] ?? 0),
                'pending' => (int) ($counts[Generation::QUEUED] ?? 0) + (int) ($counts[Generation::PROCESSING] ?? 0),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $salon = Tenancy::current() ?? abort(404);
        $data = $request->validate([
            'daily_per_customer' => ['required', 'integer', 'min:1', 'max:50'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
        Settings::set($salon, 'ai_studio.daily_per_customer', (int) $data['daily_per_customer']);
        Settings::set($salon, 'ai_studio.original_retention_days', (int) $data['retention_days']);

        return back()->with('success', __('ui.settings.saved'));
    }
}
