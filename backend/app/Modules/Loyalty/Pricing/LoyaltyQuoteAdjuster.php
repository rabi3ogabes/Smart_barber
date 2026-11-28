<?php

namespace App\Modules\Loyalty\Pricing;

use App\Modules\Catalog\Contracts\PriceAdjuster;
use App\Modules\Catalog\Pricing\Quote;
use App\Modules\Catalog\Pricing\QuoteContext;
use App\Modules\Customer\Models\Customer;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Support\LoyaltyPrograms;
use App\Modules\Loyalty\Support\PunchCardRules;
use Illuminate\Database\Eloquent\Model;

/**
 * Shows a customer's ready punch-card reward in a booking quote (read-only: the reward is spent at
 * checkout, when the booking's sale opens). Lines a membership already covers are left alone.
 */
final class LoyaltyQuoteAdjuster implements PriceAdjuster
{
    public function adjust(Quote $quote, QuoteContext $context): Quote
    {
        $customer = $context->customer;
        if (! $customer instanceof Customer || ! LoyaltyPrograms::enabled($customer->salon_id)) {
            return $quote;
        }
        $reward = self::firstReward($customer->id, $context->branch->id);
        if ($reward === null) {
            return $quote;
        }
        $rules = LoyaltyProgram::query()->findOrFail($reward->program_id)->punchCard();
        foreach ($quote->lines as $i => $line) {
            if ($line->discount !== null && ! $line->discount->isZero()) {
                continue;
            }
            $free = match ($rules->rewardType) {
                PunchCardRules::REWARD_FREE_SERVICE => $line->type === 'service' && $line->modelId === $rules->rewardServiceId,
                PunchCardRules::REWARD_FREE_ADDON => $line->type === 'addon' && $line->modelId === $rules->rewardAddonId,
                default => false,
            };
            if ($free) {
                return $quote->withLine($i, $line->withDiscount($line->unitPrice, 'loyalty_reward'));
            }
            if ($rules->rewardType === PunchCardRules::REWARD_DISCOUNT) {
                $quote = $quote->withLine($i, $line->withDiscount($line->unitPrice->percentBp($rules->rewardDiscountBp), 'loyalty_reward'));
            }
        }

        return $quote;
    }

    public function commit(Quote $quote, QuoteContext $context, Model $transaction): void
    {
        // Spent at checkout (LoyaltyListeners::opened), where the sale's lines are known for sure.
    }

    /** The oldest usable reward of a program running at the branch (current tenant). */
    public static function firstReward(int $customerId, int $branchId): ?LoyaltyReward
    {
        $programs = LoyaltyPrograms::at($branchId, LoyaltyProgram::PUNCH_CARD)->pluck('id');

        return LoyaltyReward::query()->where('customer_id', $customerId)->whereIn('program_id', $programs)->where('status', 'available')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderBy('id')->first();
    }
}
