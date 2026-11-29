<?php

namespace App\Modules\Commission\Models;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;

/**
 * An amount taken off a draft statement (an advance, a product the barber bought…), with a reason.
 *
 * @property int $id
 * @property int $statement_id
 * @property int $amount
 * @property string $reason
 * @property int $created_by
 */
class CommissionDeduction extends Model
{
    use BelongsToSalon;

    protected $fillable = ['statement_id', 'amount', 'reason', 'created_by'];

    protected static function booted(): void
    {
        $guard = function (self $d) {
            if (CommissionStatement::query()->whereKey($d->statement_id)->value('status') === CommissionStatement::APPROVED) {
                throw new AppException(ErrorCode::CommissionStatementLocked);
            }
        };
        static::creating($guard);
        static::updating($guard);
        static::deleting($guard);
    }

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
