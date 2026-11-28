<?php

namespace App\Modules\Loyalty\Actions;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Loyalty\Models\LoyaltyTransaction;
use App\Modules\Loyalty\Support\PointsRules;
use App\Modules\Loyalty\Support\PunchCardRules;

/**
 * Creates or edits a program. Rules are validated by their DTO. Once a program has ledger activity
 * its type and rules are locked — earlier earnings and refunds are computed with them — so changing
 * the deal means a new program (the old one can be deactivated; balances stay redeemable).
 */
final class SaveProgram
{
    /**
     * @param  array{type: string, name: array<string, string>, is_active: bool, starts_at?: string|null, ends_at?: string|null, rules: array<string, mixed>, branch_ids?: list<int>|null}  $data
     */
    public function __invoke(?LoyaltyProgram $program, array $data): LoyaltyProgram
    {
        $rules = match ($data['type']) {
            LoyaltyProgram::PUNCH_CARD => PunchCardRules::fromArray($data['rules'])->toArray(),
            LoyaltyProgram::POINTS => PointsRules::fromArray($data['rules'])->toArray(),
            default => throw new AppException(ErrorCode::LoyaltyRulesInvalid),
        };
        if ($program !== null && ($program->type !== $data['type'] || $program->rules != $rules)
            && LoyaltyTransaction::query()->where('program_id', $program->id)->exists()) {
            throw new AppException(ErrorCode::LoyaltyRulesLocked);
        }
        $program ??= new LoyaltyProgram;
        $program->fill([
            'type' => $data['type'],
            'name' => $data['name'],
            'is_active' => $data['is_active'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'rules' => $rules,
            'branch_ids' => ($data['branch_ids'] ?? []) === [] ? null : $data['branch_ids'],
        ])->save();

        return $program;
    }
}
