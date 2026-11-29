<?php

namespace App\Modules\Billing\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Contracts\NotificationChannel;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\BillingCredit;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionAddon;
use App\Modules\Billing\Models\SubscriptionPlan;
use App\Modules\Billing\Support\Entitlements;
use App\Modules\Billing\Support\FeatureSync;
use App\Modules\Billing\Support\Proration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A salon's subscription lifecycle (ADR-019): trial → active → (unpaid) past_due → grace →
 * suspended, back to active on payment; plan changes are prorated by day; add-ons, coupons and
 * cancellation at period end. Every change re-computes the salon's features.
 */
final class Subscriptions
{
    public function __construct(private readonly Invoicing $invoicing, private readonly FeatureSync $features, private readonly NotificationChannel $notify) {}

    public function startTrial(Salon $salon, SubscriptionPlan $plan, int $months, ?Model $actor = null): SalonSubscription
    {
        $price = $this->price($plan, $months);
        if ($plan->trial_days <= 0) {
            return $this->subscribe($salon, $plan, $months, null, $actor);
        }

        return $this->create($salon, function () use ($salon, $plan, $months, $price, $actor) {
            $now = now();
            $sub = SalonSubscription::query()->forceCreate([
                'salon_id' => $salon->id, 'plan_id' => $plan->id, 'period_months' => $months, 'status' => SalonSubscription::TRIALING,
                'price_amount' => $price, 'currency' => $plan->currency, 'trial_ends_at' => $now->copy()->addDays($plan->trial_days),
                'current_period_start' => $now, 'current_period_end' => $now->copy()->addDays($plan->trial_days),
            ]);
            AuditLogger::record('billing.trial_started', $sub, new: ['plan' => $plan->code, 'trial_ends_at' => $sub->trial_ends_at?->toIso8601ZuluString()], salonId: $salon->id, actor: $actor);

            return $sub;
        });
    }

    /** Start paying straight away (no trial). The first invoice is issued now. */
    public function subscribe(Salon $salon, SubscriptionPlan $plan, int $months, ?Coupon $coupon = null, ?Model $actor = null): SalonSubscription
    {
        $price = $this->price($plan, $months);

        return $this->create($salon, function () use ($salon, $plan, $months, $price, $coupon, $actor) {
            $now = now();
            $sub = SalonSubscription::query()->forceCreate([
                'salon_id' => $salon->id, 'plan_id' => $plan->id, 'period_months' => $months, 'status' => SalonSubscription::ACTIVE,
                'price_amount' => $price, 'currency' => $plan->currency, 'current_period_start' => $now, 'current_period_end' => $now->copy()->addMonths($months),
            ]);
            if ($coupon !== null) {
                $this->attachCoupon($sub, $coupon);
            }
            AuditLogger::record('billing.subscribed', $sub, new: ['plan' => $plan->code, 'period_months' => $months], salonId: $salon->id, actor: $actor);
            $this->invoicing->issue($salon->id, $sub, 'subscription', $this->recurringLines($sub), $sub->currency, $sub->current_period_start, $sub->current_period_end);

            return $sub;
        });
    }

    /** End the trial now (the owner chose to start, or the trial ran out): the first paid period begins. */
    public function convertTrial(SalonSubscription $sub): SalonSubscription
    {
        return DB::transaction(function () use ($sub) {
            $sub = $this->lock($sub);
            if ($sub->status !== SalonSubscription::TRIALING) {
                throw new AppException(ErrorCode::BillingInvalidTransition);
            }
            $now = now();
            $sub->forceFill(['status' => SalonSubscription::ACTIVE, 'trial_ends_at' => $sub->trial_ends_at?->min($now) ?? $now,
                'current_period_start' => $now, 'current_period_end' => $now->copy()->addMonths($sub->period_months)])->save();
            AuditLogger::record('billing.trial_converted', $sub, ['status' => 'trialing'], ['status' => 'active'], $sub->salon_id);
            $this->invoicing->issue($sub->salon_id, $sub, 'subscription', $this->recurringLines($sub), $sub->currency, $sub->current_period_start, $sub->current_period_end);
            ($this->features)($sub->salon_id);

            return $sub;
        });
    }

    /**
     * What changing to $plan for $months would cost now (nothing is written).
     *
     * @return array{lines: list<array{description: array<string, string>, amount: int}>, net: int, period_restarts: bool, remaining_days: int, period_days: int, blocked: list<string>}
     */
    public function previewChange(SalonSubscription $sub, SubscriptionPlan $plan, int $months): array
    {
        $newPrice = $this->price($plan, $months);
        $blocked = $this->limitsBlocking($sub->salon_id, $plan);
        $oldPlan = $sub->plan()->firstOrFail();
        if ($sub->status === SalonSubscription::TRIALING) {
            return ['lines' => [], 'net' => 0, 'period_restarts' => false, 'remaining_days' => 0, 'period_days' => 0, 'blocked' => $blocked];
        }
        $now = now();
        if ($months === $sub->period_months) {
            $p = Proration::change($sub->price_amount, $newPrice, $sub->current_period_start, $sub->current_period_end, $now);
            $lines = [
                ['description' => $this->words('change_charge', $plan, $p['remaining_days'], $p['period_days']), 'amount' => $p['charge']],
                ['description' => $this->words('change_unused', $oldPlan, $p['remaining_days'], $p['period_days']), 'amount' => -$p['unused']],
            ];

            return ['lines' => $lines, 'net' => $p['net'], 'period_restarts' => false, 'remaining_days' => $p['remaining_days'], 'period_days' => $p['period_days'], 'blocked' => $blocked];
        }
        // A different billing period starts a new period today: the unused part of everything
        // (plan and add-ons) is credited, and the new period is charged in full.
        $days = Proration::days($sub->current_period_start, $sub->current_period_end);
        $remaining = max(0, min($days, Proration::days($now, $sub->current_period_end)));
        $oldRecurring = $sub->price_amount + (int) $sub->activeAddons()->sum('price_amount');
        $unused = Proration::share($oldRecurring, $remaining, $days);
        $lines = [['description' => $this->words('period_charge', $plan, $months, 0), 'amount' => $newPrice]];
        foreach ($sub->activeAddons()->with('addon')->get() as $row) {
            if ($row->addon !== null && ($ap = $row->addon->priceFor($months)) !== null) {
                $lines[] = ['description' => $this->words('addon_period', $row->addon, $months, 0), 'amount' => $ap];
            }
        }
        $lines[] = ['description' => $this->words('change_unused', $oldPlan, $remaining, $days), 'amount' => -$unused];

        return ['lines' => $lines, 'net' => array_sum(array_column($lines, 'amount')), 'period_restarts' => true, 'remaining_days' => $remaining, 'period_days' => $days, 'blocked' => $blocked];
    }

    /**
     * Upgrade or downgrade now. A positive difference is invoiced; a negative one becomes credit.
     *
     * @return array{subscription: SalonSubscription, invoice: PlatformInvoice|null, credit: int}
     */
    public function changePlan(SalonSubscription $sub, SubscriptionPlan $plan, int $months, ?Model $actor = null): array
    {
        return DB::transaction(function () use ($sub, $plan, $months, $actor) {
            $sub = $this->lock($sub);
            $this->assertChangeable($sub);
            if ($plan->id === $sub->plan_id && $months === $sub->period_months) {
                throw new AppException(ErrorCode::BillingInvalidTransition);
            }
            $preview = $this->previewChange($sub, $plan, $months);
            if ($preview['blocked'] !== []) {
                throw new AppException(ErrorCode::BillingPlanLimitExceeded, data: ['limits' => $preview['blocked']]);
            }
            $old = ['plan' => $sub->plan()->value('code'), 'period_months' => $sub->period_months, 'price' => $sub->price_amount];
            $now = now();
            $sub->forceFill(['plan_id' => $plan->id, 'period_months' => $months, 'price_amount' => $this->price($plan, $months)]);
            if ($preview['period_restarts']) {
                $sub->forceFill(['current_period_start' => $now, 'current_period_end' => $now->copy()->addMonths($months)]);
                foreach ($sub->activeAddons()->with('addon')->get() as $row) {
                    $row->forceFill(['price_amount' => $row->addon?->priceFor($months) ?? $row->price_amount])->save();
                }
            }
            $sub->save();

            [$invoice, $credit] = $this->settleDifference($sub, 'change', $preview['lines'], $preview['net']);
            AuditLogger::record('billing.plan_changed', $sub, $old, ['plan' => $plan->code, 'period_months' => $months, 'net' => $preview['net']], $sub->salon_id, $actor);
            ($this->features)($sub->salon_id);

            return ['subscription' => $sub, 'invoice' => $invoice, 'credit' => $credit];
        });
    }

    /** @return array{subscription: SalonSubscription, invoice: PlatformInvoice|null} */
    public function addAddon(SalonSubscription $sub, Addon $addon, ?Model $actor = null): array
    {
        return DB::transaction(function () use ($sub, $addon, $actor) {
            $sub = $this->lock($sub);
            $this->assertChangeable($sub);
            $price = $addon->is_active ? $addon->priceFor($sub->period_months) : null;
            if ($price === null || $addon->currency !== $sub->currency) {
                throw new AppException(ErrorCode::BillingPlanInvalid);
            }
            if ($sub->activeAddons()->where('addon_id', $addon->id)->exists()) {
                throw new AppException(ErrorCode::BillingInvalidTransition);
            }
            SubscriptionAddon::query()->create(['subscription_id' => $sub->id, 'addon_id' => $addon->id, 'price_amount' => $price, 'started_at' => now()]);
            $invoice = null;
            if ($sub->status !== SalonSubscription::TRIALING) {
                $p = Proration::change(0, $price, $sub->current_period_start, $sub->current_period_end, now());
                if ($p['charge'] > 0) {
                    $invoice = $this->invoicing->issue($sub->salon_id, $sub, 'addon',
                        [['description' => $this->words('change_charge', $addon, $p['remaining_days'], $p['period_days']), 'amount' => $p['charge']]], $sub->currency);
                }
            }
            AuditLogger::record('billing.addon_added', $sub, new: ['addon' => $addon->code], salonId: $sub->salon_id, actor: $actor);
            ($this->features)($sub->salon_id);

            return ['subscription' => $sub, 'invoice' => $invoice];
        });
    }

    /** Remove an add-on now; its unused time becomes credit. */
    public function removeAddon(SalonSubscription $sub, Addon $addon, ?Model $actor = null): int
    {
        return DB::transaction(function () use ($sub, $addon, $actor) {
            $sub = $this->lock($sub);
            $row = $sub->activeAddons()->where('addon_id', $addon->id)->first() ?? throw new AppException(ErrorCode::NotFound);
            $row->forceFill(['ended_at' => now()])->save();
            $credit = 0;
            if ($sub->status !== SalonSubscription::TRIALING) {
                $credit = Proration::change($row->price_amount, 0, $sub->current_period_start, $sub->current_period_end, now())['unused'];
                if ($credit > 0) {
                    BillingCredit::query()->forceCreate(['salon_id' => $sub->salon_id, 'amount' => $credit, 'currency' => $sub->currency, 'reason' => 'proration', 'note' => $addon->code]);
                }
            }
            AuditLogger::record('billing.addon_removed', $sub, ['addon' => $addon->code], ['credit' => $credit], $sub->salon_id, $actor);
            ($this->features)($sub->salon_id);

            return $credit;
        });
    }

    public function applyCoupon(SalonSubscription $sub, string $code, ?Model $actor = null): Coupon
    {
        return DB::transaction(function () use ($sub, $code, $actor) {
            $sub = $this->lock($sub);
            $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->lockForUpdate()->first();
            if ($coupon === null) {
                throw new AppException(ErrorCode::CouponInvalid);
            }
            $this->attachCoupon($sub, $coupon);
            AuditLogger::record('billing.coupon_applied', $sub, new: ['coupon' => $coupon->code], salonId: $sub->salon_id, actor: $actor);

            return $coupon;
        });
    }

    public function cancel(SalonSubscription $sub, ?Model $actor = null): SalonSubscription
    {
        return DB::transaction(function () use ($sub, $actor) {
            $sub = $this->lock($sub);
            if (! $sub->isLive() || $sub->cancel_at_period_end) {
                throw new AppException(ErrorCode::BillingInvalidTransition);
            }
            $sub->forceFill(['cancel_at_period_end' => true])->save();
            AuditLogger::record('billing.cancel_requested', $sub, new: ['ends_at' => $sub->current_period_end->toIso8601ZuluString()], salonId: $sub->salon_id, actor: $actor);

            return $sub;
        });
    }

    public function resume(SalonSubscription $sub, ?Model $actor = null): SalonSubscription
    {
        return DB::transaction(function () use ($sub, $actor) {
            $sub = $this->lock($sub);
            if (! $sub->cancel_at_period_end || ! $sub->isLive()) {
                throw new AppException(ErrorCode::BillingInvalidTransition);
            }
            $sub->forceFill(['cancel_at_period_end' => false])->save();
            AuditLogger::record('billing.cancel_withdrawn', $sub, salonId: $sub->salon_id, actor: $actor);

            return $sub;
        });
    }

    /**
     * The period ended: cancel if asked, end the trial, or start the next period and invoice it.
     * Idempotent: a period is rolled once (the row is locked and its end moves forward).
     */
    public function rollPeriod(SalonSubscription $sub): ?string
    {
        return DB::transaction(function () use ($sub) {
            $sub = $this->lock($sub);
            if ($sub->current_period_end->isFuture()) {
                return null;
            }
            if ($sub->cancel_at_period_end && $sub->isLive()) {
                $sub->forceFill(['status' => SalonSubscription::CANCELLED, 'cancelled_at' => now()])->save();
                $this->setSalonStatus($sub->salon_id, Salon::STATUS_SUSPENDED);
                AuditLogger::record('billing.cancelled', $sub, ['status' => 'active'], ['status' => 'cancelled'], $sub->salon_id);
                ($this->features)($sub->salon_id);
                $this->notify->notify(Salon::query()->findOrFail($sub->salon_id), 'billing.cancelled', ['dedupe' => 'cancelled:'.$sub->public_id]);

                return 'cancelled';
            }
            if ($sub->status === SalonSubscription::TRIALING) {
                $this->convertTrial($sub);

                return 'converted';
            }
            if (! in_array($sub->status, [SalonSubscription::ACTIVE, SalonSubscription::PAST_DUE, SalonSubscription::GRACE], true)) {
                return null; // suspended: the clock stops until it is paid
            }
            $start = $sub->current_period_end;
            $sub->forceFill(['current_period_start' => $start, 'current_period_end' => $start->copy()->addMonths($sub->period_months)])->save();
            $this->invoicing->issue($sub->salon_id, $sub, 'renewal', $this->recurringLines($sub), $sub->currency, $sub->current_period_start, $sub->current_period_end);

            return 'renewed';
        });
    }

    /** An invoice was paid: when nothing is overdue any more the subscription is active again. */
    public function afterPayment(int $subscriptionId): void
    {
        DB::transaction(function () use ($subscriptionId) {
            $sub = SalonSubscription::query()->whereKey($subscriptionId)->lockForUpdate()->first();
            if ($sub === null || ! in_array($sub->status, [SalonSubscription::PAST_DUE, SalonSubscription::GRACE, SalonSubscription::SUSPENDED], true)) {
                return;
            }
            $overdue = PlatformInvoice::query()->where('subscription_id', $sub->id)->where('status', PlatformInvoice::OPEN)->where('due_at', '<', now())->exists();
            if ($overdue) {
                return;
            }
            $was = $sub->status;
            $sub->forceFill(['status' => SalonSubscription::ACTIVE, 'past_due_since' => null, 'grace_ends_at' => null, 'suspended_at' => null])->save();
            if ($was === SalonSubscription::SUSPENDED) {
                $this->setSalonStatus($sub->salon_id, Salon::STATUS_ACTIVE);
                if ($sub->current_period_end->isPast()) {
                    // Suspended across a period end: the next period starts today.
                    $now = now();
                    $sub->forceFill(['current_period_start' => $now, 'current_period_end' => $now->copy()->addMonths($sub->period_months)])->save();
                    $this->invoicing->issue($sub->salon_id, $sub, 'renewal', $this->recurringLines($sub), $sub->currency, $sub->current_period_start, $sub->current_period_end);
                }
                $this->notify->notify(Salon::query()->findOrFail($sub->salon_id), 'billing.reactivated', ['dedupe' => 'reactivated:'.$sub->public_id.':'.now()->timestamp]);
            }
            AuditLogger::record('billing.reactivated', $sub, ['status' => $was], ['status' => 'active'], $sub->salon_id);
            ($this->features)($sub->salon_id);
        });
    }

    /** Super Admin: suspend or reactivate by hand (logged with the reason). */
    public function setStatusByAdmin(SalonSubscription $sub, string $status, string $reason, Model $admin): SalonSubscription
    {
        return DB::transaction(function () use ($sub, $status, $reason, $admin) {
            $sub = $this->lock($sub);
            $was = $sub->status;
            if ($status === SalonSubscription::SUSPENDED) {
                $sub->forceFill(['status' => SalonSubscription::SUSPENDED, 'suspended_at' => now()])->save();
                $this->setSalonStatus($sub->salon_id, Salon::STATUS_SUSPENDED);
            } elseif ($status === SalonSubscription::ACTIVE) {
                $sub->forceFill(['status' => SalonSubscription::ACTIVE, 'past_due_since' => null, 'grace_ends_at' => null, 'suspended_at' => null, 'cancelled_at' => null, 'cancel_at_period_end' => false])->save();
                $this->setSalonStatus($sub->salon_id, Salon::STATUS_ACTIVE);
            } else {
                throw new AppException(ErrorCode::BillingInvalidTransition);
            }
            AuditLogger::record('billing.status_set', $sub, ['status' => $was], ['status' => $status, 'reason' => $reason], $sub->salon_id, $admin);
            ($this->features)($sub->salon_id);

            return $sub;
        });
    }

    /**
     * The recurring lines for one period: plan and active add-ons.
     *
     * @return list<array{description: array<string, string>, amount: int}>
     */
    public function recurringLines(SalonSubscription $sub): array
    {
        $plan = $sub->plan()->firstOrFail();
        $lines = [['description' => $this->words('period_charge', $plan, $sub->period_months, 0), 'amount' => $sub->price_amount]];
        foreach ($sub->activeAddons()->with('addon')->get() as $row) {
            if ($row->addon !== null) {
                $lines[] = ['description' => $this->words('addon_period', $row->addon, $sub->period_months, 0), 'amount' => $row->price_amount];
            }
        }

        return $lines;
    }

    /**
     * Limits the salon already uses beyond what $plan allows (a downgrade that would not fit).
     *
     * @return list<string>
     */
    public function limitsBlocking(int $salonId, SubscriptionPlan $plan): array
    {
        $usage = Entitlements::usage($salonId);
        $out = [];
        foreach ([Entitlements::BRANCHES, Entitlements::STAFF_SEATS] as $k) {
            $max = $plan->limits[$k] ?? null;
            if ($max !== null && $usage[$k] > (int) $max) {
                $out[] = $k;
            }
        }

        return $out;
    }

    public function price(SubscriptionPlan $plan, int $months): int
    {
        $price = in_array($months, SubscriptionPlan::PERIODS, true) && $plan->is_active ? $plan->priceFor($months) : null;

        return $price ?? throw new AppException(ErrorCode::BillingPlanInvalid);
    }

    /**
     * @param  list<array{description: array<string, string>, amount: int}>  $lines
     * @return array{0: PlatformInvoice|null, 1: int}
     */
    private function settleDifference(SalonSubscription $sub, string $reason, array $lines, int $net): array
    {
        if ($net > 0) {
            return [$this->invoicing->issue($sub->salon_id, $sub, $reason, $lines, $sub->currency, $sub->current_period_start, $sub->current_period_end), 0];
        }
        if ($net < 0) {
            BillingCredit::query()->forceCreate(['salon_id' => $sub->salon_id, 'amount' => -$net, 'currency' => $sub->currency, 'reason' => 'proration']);

            return [null, -$net];
        }

        return [null, 0];
    }

    private function attachCoupon(SalonSubscription $sub, Coupon $coupon): void
    {
        $plan = $sub->plan()->value('code');
        $redeemed = DB::table('coupon_redemptions')->where('coupon_id', $coupon->id)->count();
        $valid = $coupon->is_active && ($coupon->expires_at === null || $coupon->expires_at->isFuture())
            && ($coupon->max_redemptions === null || $redeemed < $coupon->max_redemptions)
            && ($coupon->plan_codes === null || in_array($plan, $coupon->plan_codes, true))
            && ($coupon->calc !== 'fixed' || $coupon->currency === null || $coupon->currency === $sub->currency)
            && ! DB::table('coupon_redemptions')->where('coupon_id', $coupon->id)->where('salon_id', $sub->salon_id)->exists();
        if (! $valid) {
            throw new AppException(ErrorCode::CouponInvalid);
        }
        DB::table('coupon_redemptions')->insert(['coupon_id' => $coupon->id, 'salon_id' => $sub->salon_id, 'subscription_id' => $sub->id, 'created_at' => now()]);
        $sub->forceFill([
            'coupon_id' => $coupon->id,
            'coupon_ends_at' => $coupon->duration === 'repeating' ? now()->addMonths(max(1, (int) $coupon->duration_months)) : null,
        ])->save();
    }

    private function assertChangeable(SalonSubscription $sub): void
    {
        if (! in_array($sub->status, [SalonSubscription::TRIALING, SalonSubscription::ACTIVE], true)) {
            throw new AppException(ErrorCode::BillingInvalidTransition); // settle what is owed first
        }
    }

    /**
     * @param  callable(): SalonSubscription  $make
     */
    private function create(Salon $salon, callable $make): SalonSubscription
    {
        return DB::transaction(function () use ($salon, $make) {
            Salon::query()->whereKey($salon->id)->lockForUpdate()->first();
            $current = Entitlements::subscription($salon->id);
            if ($current !== null && $current->status !== SalonSubscription::CANCELLED) {
                throw new AppException(ErrorCode::BillingSubscriptionExists);
            }
            $sub = $make();
            $this->setSalonStatus($salon->id, Salon::STATUS_ACTIVE);
            ($this->features)($salon->id);

            return $sub;
        });
    }

    private function lock(SalonSubscription $sub): SalonSubscription
    {
        return SalonSubscription::query()->whereKey($sub->id)->lockForUpdate()->firstOrFail();
    }

    private function setSalonStatus(int $salonId, string $status): void
    {
        $salon = Salon::query()->findOrFail($salonId);
        if ($salon->status !== Salon::STATUS_CLOSED && $salon->status !== $status) {
            $salon->forceFill(['status' => $status])->save();
        }
    }

    /**
     * Invoice line words in both languages.
     *
     * @return array<string, string>
     */
    private function words(string $key, SubscriptionPlan|Addon $item, int $a, int $b): array
    {
        $out = [];
        foreach (['en', 'ar'] as $l) {
            $out[$l] = (string) __("billing.lines.{$key}", ['name' => $item->getTranslation('name', $l, false) ?: $item->code, 'a' => $a, 'b' => $b], $l);
        }

        return $out;
    }
}
