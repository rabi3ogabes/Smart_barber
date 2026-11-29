<?php

namespace App\Modules\Billing\Support;

use App\Core\Money\Money;
use App\Modules\Billing\Models\Addon;
use App\Modules\Billing\Models\Coupon;
use App\Modules\Billing\Models\PlatformInvoice;
use App\Modules\Billing\Models\SalonSubscription;
use App\Modules\Billing\Models\SubscriptionPlan;

/**
 * Billing data for the salon's billing page and the Super Admin console. Money goes out as
 * {amount, currency, formatted} like everywhere else.
 */
final class BillingPresenter
{
    /** @return array<string, mixed> */
    public static function money(int $minor, string $currency): array
    {
        return Money::ofMinor($minor, $currency)->toArray();
    }

    /** @return array<string, mixed> */
    public static function plan(SubscriptionPlan $p): array
    {
        $prices = [];
        foreach (SubscriptionPlan::PERIODS as $m) {
            $price = $p->priceFor($m);
            $prices[] = ['months' => $m, 'price' => $price === null ? null : self::money($price, $p->currency)];
        }

        return [
            'id' => $p->public_id, 'code' => $p->code, 'name' => $p->getTranslations('name'), 'description' => $p->getTranslations('description'),
            'currency' => $p->currency, 'prices' => $prices, 'limits' => $p->limits, 'trial_days' => $p->trial_days,
            'is_public' => $p->is_public, 'is_active' => $p->is_active, 'sort_order' => $p->sort_order,
            'features' => $p->features()->pluck('feature_key')->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function addon(Addon $a): array
    {
        $prices = [];
        foreach (SubscriptionPlan::PERIODS as $m) {
            $price = $a->priceFor($m);
            $prices[] = ['months' => $m, 'price' => $price === null ? null : self::money($price, $a->currency)];
        }

        return ['id' => $a->public_id, 'code' => $a->code, 'feature' => $a->feature_key, 'name' => $a->getTranslations('name'),
            'currency' => $a->currency, 'prices' => $prices, 'limits' => $a->limits ?? (object) [], 'is_active' => $a->is_active];
    }

    /** @return array<string, mixed>|null */
    public static function subscription(?SalonSubscription $s): ?array
    {
        if ($s === null) {
            return null;
        }
        $plan = $s->plan()->first();
        $addons = $s->activeAddons()->with('addon')->get();

        return [
            'id' => $s->public_id, 'status' => $s->status, 'plan' => $plan === null ? null : ['id' => $plan->public_id, 'code' => $plan->code, 'name' => $plan->getTranslations('name')],
            'period_months' => $s->period_months, 'price' => self::money($s->price_amount, $s->currency),
            'recurring' => self::money($s->price_amount + (int) $addons->sum('price_amount'), $s->currency),
            'trial_ends_at' => $s->trial_ends_at?->toIso8601ZuluString(),
            'current_period_start' => $s->current_period_start->toIso8601ZuluString(), 'current_period_end' => $s->current_period_end->toIso8601ZuluString(),
            'cancel_at_period_end' => $s->cancel_at_period_end, 'grace_ends_at' => $s->grace_ends_at?->toIso8601ZuluString(),
            'suspended_at' => $s->suspended_at?->toIso8601ZuluString(), 'cancelled_at' => $s->cancelled_at?->toIso8601ZuluString(),
            'coupon' => $s->coupon_id === null ? null : Coupon::query()->whereKey($s->coupon_id)->value('code'),
            'addons' => $addons->map(fn ($row) => ['code' => $row->addon?->code, 'id' => $row->addon?->public_id, 'name' => $row->addon?->getTranslations('name'),
                'price' => self::money($row->price_amount, $s->currency), 'started_at' => $row->started_at->toIso8601ZuluString()])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function invoice(PlatformInvoice $i): array
    {
        $m = fn (int $v) => self::money($v, $i->currency);

        return [
            'id' => $i->public_id, 'number' => $i->number, 'status' => $i->status, 'reason' => $i->reason,
            'overdue' => $i->status === PlatformInvoice::OPEN && $i->due_at->isPast(),
            'lines' => array_map(fn (array $l) => ['description' => $l['description'], 'amount' => $m((int) $l['amount'])], $i->lines),
            'subtotal' => $m($i->subtotal_amount), 'discount' => $m($i->discount_amount), 'credit' => $m($i->credit_applied_amount),
            'tax' => $m($i->tax_amount), 'tax_rate_bp' => $i->tax_rate_bp, 'total' => $m($i->total_amount),
            'issued_at' => $i->issued_at->toIso8601ZuluString(), 'due_at' => $i->due_at->toIso8601ZuluString(),
            'paid_at' => $i->paid_at?->toIso8601ZuluString(), 'voided_at' => $i->voided_at?->toIso8601ZuluString(), 'void_reason' => $i->void_reason,
            'period_start' => $i->period_start?->toIso8601ZuluString(), 'period_end' => $i->period_end?->toIso8601ZuluString(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function meters(int $salonId): array
    {
        return array_map(fn (array $m) => $m + [
            'label' => ['en' => (string) __("billing.meters.{$m['key']}", [], 'en'), 'ar' => (string) __("billing.meters.{$m['key']}", [], 'ar')],
            'unit' => $m['key'] === Entitlements::STORAGE ? 'bytes' : 'count',
        ], Entitlements::meters($salonId));
    }
}
