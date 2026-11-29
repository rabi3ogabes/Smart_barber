<?php

namespace App\Modules\Commission\Models;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One line of the commission ledger (rule 4: append-only). An `earn` when a sale completes; a
 * `reverse` (negative) when it is refunded. Only `statement_id` may change, and only while that
 * statement is a draft.
 *
 * @property int $id
 * @property int $barber_id
 * @property int $branch_id
 * @property int $pos_order_id
 * @property int $pos_order_item_id
 * @property int|null $rule_id
 * @property string $kind
 * @property string $type
 * @property int $quantity
 * @property int $base_amount
 * @property string|null $calc
 * @property int|null $rate
 * @property int $commission_amount
 * @property int|null $reverses_id
 * @property int|null $statement_id
 * @property Carbon $occurred_at
 */
class BarberCommission extends Model
{
    use BelongsToSalon;

    public const EARN = 'earn';

    public const REVERSE = 'reverse';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(function (self $c) {
            if (array_keys($c->getDirty()) !== ['statement_id']) {
                throw new LogicException('Commission lines are append-only.');
            }
            foreach ([$c->getOriginal('statement_id'), $c->statement_id] as $id) {
                if ($id !== null && CommissionStatement::query()->whereKey($id)->value('status') === CommissionStatement::APPROVED) {
                    throw new AppException(ErrorCode::CommissionStatementLocked);
                }
            }
        });
        static::deleting(fn () => throw new LogicException('Commission lines are append-only.'));
    }

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'quantity' => 'integer', 'base_amount' => 'integer', 'commission_amount' => 'integer', 'rate' => 'integer'];
    }

    /** @return BelongsTo<CommissionRule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(CommissionRule::class);
    }
}
