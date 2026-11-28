<?php

namespace App\Modules\Loyalty\Support;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;

/**
 * Punch card: every eligible service bought on a visit of at least `minSpend` gives one punch;
 * `requiredCount` punches issue a reward (a free service, a free add-on, or a % discount) that
 * expires after `expiryDays` (null = never). Empty `eligibleServiceIds` = every service.
 */
final readonly class PunchCardRules
{
    public const REWARD_FREE_SERVICE = 'free_service';

    public const REWARD_FREE_ADDON = 'free_addon';

    public const REWARD_DISCOUNT = 'discount';

    /**
     * @param  list<int>  $eligibleServiceIds
     */
    public function __construct(
        public int $requiredCount,
        public array $eligibleServiceIds,
        public string $rewardType,
        public ?int $rewardServiceId,
        public ?int $rewardAddonId,
        public int $rewardDiscountBp,
        public int $minSpend,
        public ?int $expiryDays,
    ) {
        if ($requiredCount < 2 || $requiredCount > 50 || $minSpend < 0 || ($expiryDays !== null && $expiryDays < 1)
            || ! in_array($rewardType, [self::REWARD_FREE_SERVICE, self::REWARD_FREE_ADDON, self::REWARD_DISCOUNT], true)
            || ($rewardType === self::REWARD_FREE_SERVICE && $rewardServiceId === null)
            || ($rewardType === self::REWARD_FREE_ADDON && $rewardAddonId === null)
            || ($rewardType === self::REWARD_DISCOUNT && ($rewardDiscountBp < 1 || $rewardDiscountBp > 10000))) {
            throw new AppException(ErrorCode::LoyaltyRulesInvalid);
        }
    }

    /**
     * @param  array<string, mixed>  $r
     */
    public static function fromArray(array $r): self
    {
        return new self(
            (int) ($r['required_count'] ?? 0),
            array_values(array_map('intval', (array) ($r['eligible_service_ids'] ?? []))),
            (string) ($r['reward_type'] ?? ''),
            isset($r['reward_service_id']) ? (int) $r['reward_service_id'] : null,
            isset($r['reward_addon_id']) ? (int) $r['reward_addon_id'] : null,
            (int) ($r['reward_discount_bp'] ?? 0),
            (int) ($r['min_spend_amount'] ?? 0),
            isset($r['expiry_days']) ? (int) $r['expiry_days'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'required_count' => $this->requiredCount,
            'eligible_service_ids' => $this->eligibleServiceIds,
            'reward_type' => $this->rewardType,
            'reward_service_id' => $this->rewardServiceId,
            'reward_addon_id' => $this->rewardAddonId,
            'reward_discount_bp' => $this->rewardDiscountBp,
            'min_spend_amount' => $this->minSpend,
            'expiry_days' => $this->expiryDays,
        ];
    }

    public function eligible(?int $serviceId): bool
    {
        return $serviceId !== null && ($this->eligibleServiceIds === [] || in_array($serviceId, $this->eligibleServiceIds, true));
    }
}
