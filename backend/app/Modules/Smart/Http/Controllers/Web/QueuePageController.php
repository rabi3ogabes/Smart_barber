<?php

namespace App\Modules\Smart\Http\Controllers\Web;

use App\Core\Authorization\Access;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Branch;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Booking\Events\BookingChanged;
use App\Modules\Catalog\Models\Service;
use App\Modules\Smart\Models\QueueEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard → Queue: the live walk-in board for a branch. The board's data and actions are the
 * same JSON endpoints the staff app uses (StaffQueueController), on the session.
 */
final class QueuePageController
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $branches = Access::visibleBranches($user);
        $branch = $branches->firstWhere('public_id', $request->query('branch')) ?? $branches->first();
        $locale = app()->getLocale();

        return Inertia::render('Queue/Index', [
            'branches' => $branches->map(fn (Branch $b) => ['id' => $b->public_id, 'name' => $b->getTranslation('name', $locale)])->values(),
            'branch' => $branch?->public_id,
            'timezone' => $branch->timezone ?? 'Asia/Qatar',
            'services' => Service::query()->where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn (Service $s) => ['id' => $s->public_id, 'name' => $s->getTranslations('name'), 'duration_minutes' => $s->duration_minutes])->values(),
            'priorities' => QueueEntry::PRIORITIES,
            'channel' => $branch === null ? null : BookingChanged::channelName((string) Salon::query()->whereKey(Tenancy::id())->value('public_id'), $branch->public_id),
            'broadcasting' => config('broadcasting.default') === 'reverb',
        ]);
    }
}
