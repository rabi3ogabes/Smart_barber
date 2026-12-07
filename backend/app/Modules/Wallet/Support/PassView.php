<?php

namespace App\Modules\Wallet\Support;

use App\Core\Money\Money;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Loyalty\Models\LoyaltyAccount;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyReward;
use App\Modules\Loyalty\Support\PunchCardRules;
use App\Modules\Wallet\Models\WalletCardDesign;
use App\Modules\Wallet\Models\WalletPass;

/**
 * What every surface shows for a wallet card (Apple pass, Google object, web card, customer app,
 * desk scan). Every number comes from the loyalty ledger caches and the customer record — nothing
 * is counted here, and nothing is computed on a client. Call inside the pass's salon.
 */
final class PassView
{
    /**
     * @param  array<string, mixed>  $design
     * @param  list<array{id: string, expires_at: string|null}>  $rewards
     */
    public function __construct(
        public readonly WalletPass $pass,
        public readonly Salon $salon,
        public readonly LoyaltyProgram $program,
        public readonly array $design,
        public readonly string $locale,
        public readonly int $stamps,
        public readonly int $required,
        public readonly int $visits,
        public readonly array $rewards,
        public readonly string $rewardLabel,
        public readonly ?string $terms,
        public readonly string $customerName,
        public readonly bool $active,
    ) {}

    public static function for(WalletPass $pass, ?string $locale = null, ?WalletCardDesign $card = null): self
    {
        $pass->loadMissing('program', 'customer');
        $program = $pass->program;
        $salon = Salon::query()->findOrFail($pass->salon_id);
        $customer = $pass->customer;
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : (in_array($customer->locale, ['ar', 'en'], true) ? $customer->locale : 'ar');
        $card ??= WalletCardDesign::query()->where('program_id', $program->id)->first();
        $account = LoyaltyAccount::query()->where('program_id', $program->id)->where('customer_id', $pass->customer_id)->first();
        $rules = $program->type === LoyaltyProgram::PUNCH_CARD ? $program->punchCard() : null;
        $rewards = LoyaltyReward::query()->where('program_id', $program->id)->where('customer_id', $pass->customer_id)->where('status', 'available')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderBy('id')->get()
            ->map(fn (LoyaltyReward $r) => ['id' => $r->public_id, 'expires_at' => $r->expires_at?->toIso8601ZuluString()])->values()->all();

        return new self(
            pass: $pass,
            salon: $salon,
            program: $program,
            design: CardDesign::normalize($card?->design),
            locale: $locale,
            stamps: max(0, $account !== null ? $account->punches : 0),
            required: $rules !== null ? $rules->requiredCount : 10,
            visits: (int) $customer->visits_count,
            rewards: $rewards,
            rewardLabel: $rules !== null ? self::rewardLabel($rules, $locale, $salon->currency) : '',
            terms: $card?->termsFor($locale),
            customerName: (string) $customer->name,
            active: $card !== null && $card->is_active && ! $program->trashed() && $program->is_active,
        );
    }

    public static function rewardLabel(PunchCardRules $rules, string $locale, string $currency): string
    {
        return match ($rules->rewardType) {
            PunchCardRules::REWARD_FREE_SERVICE => __('wallet.reward_free', ['item' => self::name(Service::query()->withTrashed()->find($rules->rewardServiceId)?->getTranslation('name', $locale))], $locale),
            PunchCardRules::REWARD_FREE_ADDON => __('wallet.reward_free', ['item' => self::name(ServiceAddon::query()->find($rules->rewardAddonId)?->getTranslation('name', $locale))], $locale),
            default => __('wallet.reward_discount', ['percent' => rtrim(rtrim(number_format($rules->rewardDiscountBp / 100, 2, '.', ''), '0'), '.')], $locale),
        };
    }

    private static function name(?string $name): string
    {
        return filled($name) ? (string) $name : '—';
    }

    public function salonName(): string
    {
        $name = $this->salon->getTranslation('name', $this->locale, false);

        return filled($name) ? (string) $name : (string) $this->salon->getTranslation('name', 'en', false);
    }

    public function programName(): string
    {
        $name = $this->program->getTranslation('name', $this->locale, false);

        return filled($name) ? (string) $name : (string) $this->program->getTranslation('name', 'en', false);
    }

    public function left(): int
    {
        return max(0, $this->required - $this->stamps);
    }

    /**
     * The card as JSON for the dashboard, the apps and the desk scan.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->pass->public_id,
            'salon' => $this->salonName(),
            'program' => ['id' => $this->program->public_id, 'name' => $this->programName()],
            'customer' => ['id' => $this->pass->customer->public_id, 'name' => $this->customerName],
            'stamps' => $this->stamps,
            'required' => $this->required,
            'left' => $this->left(),
            'visits' => $this->visits,
            'rewards' => $this->rewards,
            'reward_ready' => $this->rewards !== [],
            'reward_label' => $this->rewardLabel,
            'terms' => $this->terms,
            'design' => $this->design,
            'code' => $this->pass->formattedCode(),
            'url' => $this->pass->url(),
            'active' => $this->active,
            'apple_added' => $this->pass->apple_added_at !== null,
            'google_added' => $this->pass->google_added_at !== null,
            'locale' => $this->locale,
        ];
    }

    public function money(int $minor): Money
    {
        return Money::ofMinor($minor, $this->salon->currency);
    }
}
