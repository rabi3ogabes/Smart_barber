<?php

namespace App\Modules\Loyalty\Support;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;

/**
 * Points: `earnPerUnit` points per whole currency unit paid on eligible lines (rounded down);
 * each point is worth `pointValue` minor units when redeemed, from `minRedeem` points; earned
 * points expire after `expiryDays` (null = never).
 */
final readonly class PointsRules
{
    public function __construct(public int $earnPerUnit, public int $pointValue, public int $minRedeem, public ?int $expiryDays)
    {
        if ($earnPerUnit < 1 || $earnPerUnit > 1000 || $pointValue < 1 || $pointValue > 100000 || $minRedeem < 1 || ($expiryDays !== null && $expiryDays < 1)) {
            throw new AppException(ErrorCode::LoyaltyRulesInvalid);
        }
    }

    /**
     * @param  array<string, mixed>  $r
     */
    public static function fromArray(array $r): self
    {
        return new self((int) ($r['earn_per_unit'] ?? 0), (int) ($r['point_value'] ?? 0), (int) ($r['min_redeem'] ?? 0), isset($r['expiry_days']) ? (int) $r['expiry_days'] : null);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['earn_per_unit' => $this->earnPerUnit, 'point_value' => $this->pointValue, 'min_redeem' => $this->minRedeem, 'expiry_days' => $this->expiryDays];
    }

    /** Points earned for an amount of minor units in a currency with [scale] decimals. */
    public function earn(int $minor, int $scale): int
    {
        return intdiv(max(0, $minor) * $this->earnPerUnit, 10 ** $scale);
    }
}
