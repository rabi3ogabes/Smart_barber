<?php

namespace App\Modules\Billing\Models;

use App\Core\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * A feature sold on its own (AI Studio, WhatsApp, Marketing …). `limits` adds to the plan's.
 *
 * @property int $id
 * @property string $public_id
 * @property string $code
 * @property string $feature_key
 * @property string $currency
 * @property array<int, int> $prices months => total price (JSON keys "1", "3"… read back as ints)
 * @property array<string, int>|null $limits
 * @property bool $is_active
 * @property int $sort_order
 */
class Addon extends Model
{
    use HasPublicId, HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected $fillable = ['code', 'feature_key', 'name', 'description', 'currency', 'prices', 'limits', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['prices' => 'array', 'limits' => 'array', 'is_active' => 'boolean'];
    }

    public function priceFor(int $months): ?int
    {
        return array_key_exists($months, $this->prices) ? (int) $this->prices[$months] : null;
    }
}
