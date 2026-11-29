<?php

namespace App\Modules\Billing\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Contracts\NotificationChannel;
use App\Core\Money\Money;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Support\FeatureSync;
use App\Modules\Billing\Support\PlatformSettings;
use Illuminate\Support\Facades\DB;

/**
 * The daily billing run (`billing:run`, ADR-019), safe to repeat:
 *  1. trial ending in 3 days → one reminder;
 *  2. periods that ended → cancel, convert the trial, or renew (invoice);
 *  3. dunning on overdue invoices: past_due at once with reminder emails on the configured days
 *     after the due date, grace after `billing.grace_days`, suspended after
 *     `billing.suspend_after_grace_days` more. Payment at any point makes the salon active again.
 */
final class RunBilling
{
    public function __construct(private readonly Subscriptions $subscriptions, private readonly NotificationChannel $notify, private readonly FeatureSync $features) {}

    /** @return array{trial_reminders: int, rolled: int, reminders: int, grace: int, suspended: int} */
    public function __invoke(): array
    {
        $out = ['trial_reminders' => 0, 'rolled' => 0, 'reminders' => 0, 'grace' => 0, 'suspended' => 0];

        SalonSubscription::query()->where('status', SalonSubscription::TRIALING)->whereBetween('trial_ends_at', [now(), now()->addDays(3)])
            ->each(function (SalonSubscription $s) use (&$out) {
                $salon = Salon::query()->find($s->salon_id);
                if ($salon !== null) {
                    $this->notify->notify($salon, 'billing.trial_ending', ['date' => $s->trial_ends_at?->setTimezone($salon->timezone ?: 'Asia/Qatar')->format('Y-m-d'), 'dedupe' => 'trial:'.$s->public_id]);
                    $out['trial_reminders']++;
                }
            });

        SalonSubscription::query()->whereIn('status', [...SalonSubscription::LIVE])->where('current_period_end', '<=', now())->pluck('id')
            ->each(function (int $id) use (&$out) {
                // A long-unbilled subscription catches up one period per run step.
                for ($i = 0; $i < 24; $i++) {
                    $sub = SalonSubscription::query()->findOrFail($id);
                    if ($this->subscriptions->rollPeriod($sub) === null) {
                        break;
                    }
                    $out['rolled']++;
                    if (! $sub->refresh()->isLive()) {
                        break;
                    }
                }
            });

        $graceDays = (int) PlatformSettings::get('billing.grace_days');
        $suspendDays = (int) PlatformSettings::get('billing.suspend_after_grace_days');
        $reminderDays = array_values(array_map('intval', (array) PlatformSettings::get('billing.reminder_days')));

        PlatformInvoice::query()->where('status', PlatformInvoice::OPEN)->where('due_at', '<', now())->whereNotNull('subscription_id')->orderBy('due_at')->get()
            ->each(function (PlatformInvoice $invoice) use (&$out, $graceDays, $suspendDays, $reminderDays) {
                DB::transaction(function () use ($invoice, &$out, $graceDays, $suspendDays, $reminderDays) {
                    $sub = SalonSubscription::query()->whereKey($invoice->subscription_id)->lockForUpdate()->first();
                    $invoice = PlatformInvoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                    if ($sub === null || $invoice->status !== PlatformInvoice::OPEN) {
                        return;
                    }
                    $salon = Salon::query()->findOrFail($sub->salon_id);
                    $daysLate = (int) $invoice->due_at->diffInDays(now());

                    if ($sub->status === SalonSubscription::ACTIVE) {
                        $sub->forceFill(['status' => SalonSubscription::PAST_DUE, 'past_due_since' => $invoice->due_at])->save();
                        AuditLogger::record('billing.past_due', $sub, ['status' => 'active'], ['status' => 'past_due', 'invoice' => $invoice->number], $sub->salon_id);
                    }
                    $next = $reminderDays[$invoice->reminders_sent] ?? null;
                    if ($next !== null && $daysLate >= $next) {
                        $invoice->forceFill(['reminders_sent' => $invoice->reminders_sent + 1, 'last_reminded_at' => now()])->save();
                        $this->notify->notify($salon, 'billing.payment_overdue', [
                            'number' => $invoice->number, 'amount' => Money::ofMinor($invoice->total_amount, $invoice->currency)->format(),
                            'days' => (string) $daysLate, 'dedupe' => "overdue:{$invoice->number}:{$invoice->reminders_sent}",
                        ]);
                        $out['reminders']++;
                    }
                    $since = $sub->past_due_since ?? $invoice->due_at;
                    if ($sub->status === SalonSubscription::PAST_DUE && now()->greaterThanOrEqualTo($since->copy()->addDays($graceDays))) {
                        $sub->forceFill(['status' => SalonSubscription::GRACE, 'grace_ends_at' => now()->addDays($suspendDays)])->save();
                        AuditLogger::record('billing.grace', $sub, ['status' => 'past_due'], ['status' => 'grace'], $sub->salon_id);
                        $this->notify->notify($salon, 'billing.grace_started', ['number' => $invoice->number,
                            'date' => $sub->grace_ends_at?->setTimezone($salon->timezone ?: 'Asia/Qatar')->format('Y-m-d'), 'dedupe' => 'grace:'.$sub->public_id.':'.$invoice->number]);
                        $out['grace']++;
                    } elseif ($sub->status === SalonSubscription::GRACE && $sub->grace_ends_at !== null && now()->greaterThanOrEqualTo($sub->grace_ends_at)) {
                        $sub->forceFill(['status' => SalonSubscription::SUSPENDED, 'suspended_at' => now()])->save();
                        if ($salon->status === Salon::STATUS_ACTIVE) {
                            $salon->forceFill(['status' => Salon::STATUS_SUSPENDED])->save();
                        }
                        AuditLogger::record('billing.suspended', $sub, ['status' => 'grace'], ['status' => 'suspended', 'invoice' => $invoice->number], $sub->salon_id);
                        $this->notify->notify($salon, 'billing.suspended', ['number' => $invoice->number, 'dedupe' => 'suspended:'.$sub->public_id.':'.$invoice->number]);
                        ($this->features)($sub->salon_id);
                        $out['suspended']++;
                    }
                });
            });

        return $out;
    }
}
