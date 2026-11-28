<?php

namespace App\Modules\Smart\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Tenancy;
use App\Modules\Smart\Actions\ManageQueue;
use App\Modules\Smart\Models\CustomerInsight;
use App\Modules\Smart\Models\RebookingReminder;
use App\Modules\Smart\Support\MatchScorer;
use App\Modules\Smart\Support\RebookingSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Smart features: rebooking reminders (timing, quiet hours, cap, snooze), the barber
 * match weights, and the queue's size. Shows what reminders did in the last 30 days — counts
 * from the database, nothing estimated.
 */
final class SmartSettingsController
{
    public function show(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $salon = Tenancy::current() ?? abort(404);
        $since = now()->subDays(30);

        return Inertia::render('Settings/Smart', [
            'rebooking' => RebookingSettings::for($salon),
            'weights' => MatchScorer::weights((array) Settings::get($salon, 'smart.matching.weights', [])),
            'queueMax' => (int) Settings::get($salon, 'smart.queue.max_waiting', ManageQueue::MAX_WAITING_DEFAULT),
            'stats' => [
                'predicted' => CustomerInsight::query()->count(),
                'sent' => RebookingReminder::query()->where('sent_at', '>=', $since)->count(),
                'booked' => RebookingReminder::query()->where('sent_at', '>=', $since)->where('outcome', RebookingReminder::BOOKED)->count(),
                'snoozed' => RebookingReminder::query()->where('sent_at', '>=', $since)->where('outcome', RebookingReminder::SNOOZED)->count(),
            ],
            'can' => ['update' => Access::scope($user, 'salon.settings.update') !== null],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_if(Access::scope($user, 'salon.settings.update') === null, 403);
        $salon = Tenancy::current() ?? abort(404);
        $time = ['required', 'date_format:H:i'];
        $data = $request->validate([
            'rebooking.offset_days' => ['required', 'integer', 'min:0', 'max:14'],
            'rebooking.cap_days' => ['required', 'integer', 'min:7', 'max:90'],
            'rebooking.late_days' => ['required', 'integer', 'min:0', 'max:60'],
            'rebooking.quiet_start' => $time,
            'rebooking.quiet_end' => $time,
            'rebooking.snooze_days' => ['required', 'integer', Rule::in([3, 7, 14, 30])],
            'weights' => ['required', 'array'],
            'weights.*' => ['required', 'integer', 'min:0', 'max:100'],
            'queue_max' => ['required', 'integer', 'min:1', 'max:200'],
        ]);
        $weights = array_intersect_key($data['weights'], array_flip(MatchScorer::FACTORS));
        if (array_sum($weights) === 0) {
            return back()->withErrors(['weights' => __('ui.smart_settings.weights_zero')]);
        }
        Settings::set($salon, 'smart.rebooking', $data['rebooking']);
        Settings::set($salon, 'smart.matching.weights', MatchScorer::weights($weights));
        Settings::set($salon, 'smart.queue.max_waiting', (int) $data['queue_max']);

        return back()->with('success', __('ui.settings.saved'));
    }
}
