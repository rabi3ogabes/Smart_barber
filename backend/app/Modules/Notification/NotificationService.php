<?php

namespace App\Modules\Notification;

use App\Core\Authorization\Access;
use App\Core\Contracts\NotificationChannel;
use App\Core\Identity\Models\User;
use App\Core\Tenancy\Models\Salon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Inventory\Models\BranchStock;
use App\Modules\Notification\Jobs\SendNotification;
use App\Modules\Notification\Models\NotificationLog;
use App\Modules\Notification\Support\NotificationCatalog;
use App\Modules\Notification\Support\NotificationRouter;
use App\Modules\Notification\Support\Recipient;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * The notification hub (ADR-016). For each channel the salon uses for the event it writes a log
 * row — queued, or suppressed with the reason — and queues one job per queued row, after the
 * surrounding transaction commits. Nothing is sent inside the request (rule 9).
 */
final class NotificationService implements NotificationChannel
{
    public function notify(Model $notifiable, string $eventKey, array $variables = []): void
    {
        $this->send($notifiable, $eventKey, $variables);
    }

    /**
     * @param  array<string, mixed>  $variables
     * @param  list<string>|null  $channels  campaigns choose their channel
     * @return list<NotificationLog>
     */
    public function send(Model $notifiable, string $event, array $variables = [], ?array $channels = null, ?int $campaignId = null): array
    {
        if (NotificationCatalog::get($event) === null) {
            Log::warning('Unknown notification event', ['event' => $event]);

            return [];
        }
        $salon = $notifiable instanceof Salon ? $notifiable
            : (Tenancy::current() ?? (isset($notifiable->salon_id) ? Salon::query()->find($notifiable->salon_id) : null));
        if ($salon === null) {
            return [];
        }

        return Tenancy::runAs($salon, function () use ($salon, $notifiable, $event, $variables, $channels, $campaignId) {
            $logs = [];
            foreach ($this->recipients($salon, $notifiable, $event) as $to) {
                $dedupe = $variables['dedupe'] ?? null;
                foreach ($channels ?? NotificationRouter::channelsFor($salon, $event) as $channel) {
                    if (is_string($dedupe) && NotificationLog::query()->where('notifiable_type', $to->record->getMorphClass())->where('notifiable_id', $to->record->getKey())
                        ->where('event_key', $event)->where('channel', $channel)->where('variables->dedupe', $dedupe)->exists()) {
                        continue; // this exact message was already handled
                    }
                    $decision = NotificationRouter::decide($salon, $to, $event, $channel, $variables);
                    $log = NotificationLog::query()->create([
                        'notifiable_type' => $to->record->getMorphClass(),
                        'notifiable_id' => $to->record->getKey(),
                        'event_key' => $event,
                        'channel' => $channel,
                        'locale' => $to->locale,
                        'campaign_id' => $campaignId,
                        'status' => $decision['reason'] === null ? NotificationLog::QUEUED : NotificationLog::SUPPRESSED,
                        'reason' => $decision['reason'],
                        'variables' => $variables + ($decision['whatsapp_template'] !== null ? ['whatsapp_template' => $decision['whatsapp_template']] : []),
                    ]);
                    if ($log->status === NotificationLog::QUEUED) {
                        SendNotification::dispatch($log->id)->afterCommit();
                    }
                    $logs[] = $log;
                }
            }

            return $logs;
        });
    }

    /**
     * The people an event reaches. A time-off request goes to whoever may approve it in the
     * barber's branches; everything else to the notifiable itself.
     *
     * @return list<Recipient>
     */
    private function recipients(Salon $salon, Model $notifiable, string $event): array
    {
        if ($event === 'staff.time_off_requested' && $notifiable instanceof Barber) {
            $branches = $notifiable->branches()->pluck('branches.id')->all();

            return User::query()->whereHas('memberships', fn ($q) => $q->where('salon_id', $salon->id)->where('status', 'active'))
                ->where('id', '!=', $notifiable->user_id)->get()
                ->filter(fn (User $u) => Tenancy::runAs($salon, function () use ($u, $salon, $branches) {
                    Tenancy::set($salon, $u->membershipIn((int) $salon->id));

                    return Access::scope($u, 'schedule.update') !== null && Access::allowsInAnyBranch($u, 'schedule.update', $branches);
                }))
                ->map(fn (User $u) => Recipient::resolve($u))->filter()->values()->all();
        }
        // Account events (billing, support access) go to whoever manages the salon's billing: the owners.
        if ($notifiable instanceof Salon) {
            return $this->holders($salon, ['billing.manage'], [], null);
        }
        if ($event === 'inventory.low_stock' && $notifiable instanceof BranchStock) {
            return $this->holders($salon, ['inventory.manage', 'inventory.adjust'], [$notifiable->branch_id], null);
        }
        $to = Recipient::resolve($notifiable);

        return $to === null ? [] : [$to];
    }

    /**
     * Active members who hold any of $permissions in any of $branches.
     *
     * @param  list<string>  $permissions
     * @param  list<int>  $branches
     * @return list<Recipient>
     */
    private function holders(Salon $salon, array $permissions, array $branches, ?int $exceptUserId): array
    {
        return User::query()->whereHas('memberships', fn ($q) => $q->where('salon_id', $salon->id)->where('status', 'active'))
            ->when($exceptUserId !== null, fn ($q) => $q->where('id', '!=', $exceptUserId))->get()
            ->filter(fn (User $u) => Tenancy::runAs($salon, function () use ($u, $salon, $permissions, $branches) {
                Tenancy::set($salon, $u->membershipIn((int) $salon->id));
                foreach ($permissions as $p) {
                    if (Access::scope($u, $p) !== null && Access::allowsInAnyBranch($u, $p, $branches)) {
                        return true;
                    }
                }

                return false;
            }))
            ->map(fn (User $u) => Recipient::resolve($u))->filter()->values()->all();
    }
}
