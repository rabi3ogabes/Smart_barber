<?php

namespace App\Modules\Wallet\Models;

use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Loyalty\Models\LoyaltyProgram;
use App\Modules\Wallet\Support\CardDesign;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The wallet look of one punch-card program. `design` is always stored normalised
 * (CardDesign::normalize), so readers never see an unknown key or an unsafe value.
 *
 * @property int $id
 * @property int $salon_id
 * @property int $program_id
 * @property array<string, mixed> $design
 * @property array{en?: string, ar?: string}|null $terms
 * @property bool $is_active
 * @property int $version
 * @property-read LoyaltyProgram $program
 */
class WalletCardDesign extends Model
{
    use BelongsToSalon;

    protected $fillable = ['program_id', 'design', 'terms', 'is_active'];

    protected $attributes = ['is_active' => true, 'version' => 1];

    protected function casts(): array
    {
        return ['design' => 'array', 'terms' => 'array', 'is_active' => 'boolean', 'version' => 'integer'];
    }

    /** @return BelongsTo<LoyaltyProgram, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'program_id');
    }

    /** @return array<string, mixed> */
    public function look(): array
    {
        return CardDesign::normalize($this->design);
    }

    public function termsFor(string $locale): ?string
    {
        $terms = $this->terms ?? [];

        return filled($terms[$locale] ?? null) ? (string) $terms[$locale] : (filled($terms['en'] ?? null) ? (string) $terms['en'] : null);
    }
}
