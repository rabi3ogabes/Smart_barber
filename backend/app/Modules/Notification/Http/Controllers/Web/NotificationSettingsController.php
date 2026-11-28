<?php

namespace App\Modules\Notification\Http\Controllers\Web;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Http\ApiResponse;
use App\Core\Settings\Settings;
use App\Core\Tenancy\Tenancy;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Models\NotificationTemplate;
use App\Modules\Notification\Support\NotificationCatalog;
use App\Modules\Notification\Support\NotificationRouter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Notifications (notification.templates.manage): which channels each event uses,
 * the salon's own wording per channel and language (the platform default shows until changed),
 * and the last 30 days of delivery by channel.
 */
final class NotificationSettingsController
{
    public function show(): Response
    {
        $salon = Tenancy::current() ?? abort(404);
        $events = [];
        foreach (NotificationCatalog::EVENTS as $key => $def) {
            if (! empty($def['marketing'])) {
                continue; // campaigns choose their own channel
            }
            $events[] = [
                'key' => $key,
                'audience' => $def['audience'],
                'channels' => NotificationRouter::channelsFor($salon, $key),
                'defaults' => ['ar' => trans("notifications.{$key}", [], 'ar'), 'en' => trans("notifications.{$key}", [], 'en')],
            ];
        }

        return Inertia::render('Settings/Notifications', [
            'events' => $events,
            'channels' => NotificationCatalog::CHANNELS,
            'templates' => NotificationTemplate::query()->get()->map(fn (NotificationTemplate $t) => $t->only(['event_key', 'channel', 'locale', 'subject', 'body', 'whatsapp_template', 'is_active']))->values(),
            'stats' => NotificationLog::query()->where('created_at', '>=', now()->subDays(30))->groupBy('channel', 'status')
                ->selectRaw('channel, status, count(*) as n')->get()->groupBy('channel')
                ->map(fn ($rows) => $rows->pluck('n', 'status')->map(fn ($n) => (int) $n)),
        ]);
    }

    public function channels(Request $request): JsonResponse
    {
        $salon = Tenancy::current() ?? abort(404);
        $data = $request->validate(['event' => ['required', Rule::in(array_keys(NotificationCatalog::EVENTS))], 'channels' => ['present', 'array'], 'channels.*' => [Rule::in(NotificationCatalog::CHANNELS)]]);
        if (NotificationCatalog::isMarketing($data['event'])) {
            throw new AppException(ErrorCode::ValidationFailed, errors: ['event' => [__('validation.in', ['attribute' => 'event'])]]);
        }
        $all = (array) Settings::get($salon, 'notifications.channels', []);
        $all[$data['event']] = array_values(array_unique($data['channels']));
        Settings::set($salon, 'notifications.channels', $all);

        return ApiResponse::success(['event' => $data['event'], 'channels' => NotificationRouter::channelsFor($salon, $data['event'])]);
    }

    /** Saves (or, with an empty body, removes) the salon's wording for one event, channel and language. */
    public function template(Request $request): JsonResponse
    {
        $data = $request->validate([
            'event' => ['required', Rule::in(array_keys(NotificationCatalog::EVENTS))],
            'channel' => ['required', Rule::in(NotificationCatalog::CHANNELS)],
            'locale' => ['required', Rule::in(['ar', 'en'])],
            'subject' => ['nullable', 'string', 'max:190'],
            'body' => ['nullable', 'string', 'max:2000'],
            'whatsapp_template' => ['nullable', 'string', 'max:120'],
        ]);
        $key = ['event_key' => $data['event'], 'channel' => $data['channel'], 'locale' => $data['locale']];
        if (trim((string) ($data['body'] ?? '')) === '' && empty($data['whatsapp_template'])) {
            NotificationTemplate::query()->where($key)->delete();

            return ApiResponse::success(null);
        }
        $row = NotificationTemplate::query()->updateOrCreate($key, [
            'subject' => $data['subject'] ?? null,
            'body' => (string) ($data['body'] ?? ''),
            'whatsapp_template' => $data['channel'] === 'whatsapp' ? ($data['whatsapp_template'] ?? null) : null,
            'is_active' => true,
        ]);

        return ApiResponse::success($row->only(['event_key', 'channel', 'locale', 'subject', 'body', 'whatsapp_template', 'is_active']));
    }
}
