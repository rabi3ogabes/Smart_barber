<?php

namespace App\Modules\Loyalty\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Loyalty\Support\PointsRules;
use App\Modules\Loyalty\Support\PunchCardRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A loyalty program: a punch card ("buy 5, get 1 free") or points. `rules` is validated through a
 * typed DTO per type (erd §9).
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property string $type
 * @property bool $is_active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property array<string, mixed> $rules
 * @property list<int>|null $branch_ids
 */
class LoyaltyProgram extends Model
{
    use BelongsToSalon, HasPublicId, HasTranslations, SoftDeletes;

    public const PUNCH_CARD = 'punch_card';

    public const POINTS = 'points';

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = ['type', 'name', 'is_active', 'starts_at', 'ends_at', 'rules', 'branch_ids'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'rules' => 'array', 'branch_ids' => 'array'];
    }

    public function punchCard(): PunchCardRules
    {
        return PunchCardRules::fromArray($this->rules);
    }

    public function points(): PointsRules
    {
        return PointsRules::fromArray($this->rules);
    }

    /** Running now and valid at the branch. */
    public function appliesAt(int $branchId): bool
    {
        $now = now();

        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->lte($now))
            && ($this->ends_at === null || $this->ends_at->gt($now))
            && ($this->branch_ids === null || $this->branch_ids === [] || in_array($branchId, $this->branch_ids, true));
    }
}
