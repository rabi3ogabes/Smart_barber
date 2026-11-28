<?php

namespace App\Modules\Inventory\Models;

use App\Core\Audit\Auditable;
use App\Core\Money\Money;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Core\Tenancy\Tenancy;
use App\Modules\Catalog\Enums\TaxClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * A retail product the POS can sell (Phase 6: catalog only). Stock, suppliers and movements arrive
 * with the Inventory phase (13) and plug in through RecordStockMovement.
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $category_id
 * @property string $sku
 * @property string|null $barcode
 * @property int $cost_amount
 * @property int $retail_price
 * @property TaxClass $tax_class
 * @property string $usage
 * @property bool $is_active
 */
class Product extends Model
{
    use Auditable, BelongsToSalon, HasPublicId, HasTranslations, SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = ['category_id', 'sku', 'barcode', 'name', 'cost_amount', 'retail_price', 'tax_class', 'usage', 'is_active'];

    protected $attributes = ['tax_class' => 'standard', 'usage' => 'retail', 'is_active' => true, 'cost_amount' => 0];

    protected function casts(): array
    {
        return ['tax_class' => TaxClass::class, 'is_active' => 'boolean', 'retail_price' => 'integer', 'cost_amount' => 'integer'];
    }

    /** @return BelongsTo<ProductCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function priceMoney(): Money
    {
        return Money::ofMinor($this->retail_price, (string) (Tenancy::current()->currency ?? 'QAR'));
    }
}
