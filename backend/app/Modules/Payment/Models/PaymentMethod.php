<?php

namespace App\Modules\Payment\Models;

use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Payment\Enums\PaymentMethodType;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * A way the salon accepts money (cash, card terminal, online, wallet, other), configurable per salon.
 *
 * @property int $id
 * @property int $salon_id
 * @property string $code
 * @property PaymentMethodType $type
 * @property bool $is_active
 * @property int $sort_order
 */
class PaymentMethod extends Model
{
    use BelongsToSalon, HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = ['code', 'name', 'type', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => PaymentMethodType::class, 'is_active' => 'boolean'];
    }
}
