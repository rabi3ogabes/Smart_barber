<?php

namespace App\Modules\Commission\Models;

use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use App\Modules\Staff\Models\Barber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A barber's commissions for a period: draft (refreshable, deductions editable) → approved, which
 * locks it. A locked statement, its lines and deductions can't change; later refunds land in the
 * next period's statement.
 *
 * @property int $id
 * @property string $public_id
 * @property int $barber_id
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property string $status
 * @property int $services_amount
 * @property int $products_amount
 * @property int $tips_amount
 * @property int $deductions_amount
 * @property int $total_amount
 * @property string $currency
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 */
class CommissionStatement extends Model
{
    use BelongsToSalon, HasPublicId;

    public const DRAFT = 'draft';

    public const APPROVED = 'approved';

    protected $fillable = ['barber_id', 'period_start', 'period_end', 'currency'];

    protected $attributes = ['status' => self::DRAFT, 'services_amount' => 0, 'products_amount' => 0, 'tips_amount' => 0, 'deductions_amount' => 0, 'total_amount' => 0];

    protected static function booted(): void
    {
        static::updating(function (self $s) {
            if ($s->getOriginal('status') === self::APPROVED) {
                throw new AppException(ErrorCode::CommissionStatementLocked);
            }
        });
        static::deleting(function (self $s) {
            if ($s->getOriginal('status') === self::APPROVED) {
                throw new AppException(ErrorCode::CommissionStatementLocked);
            }
        });
    }

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'approved_at' => 'datetime',
            'services_amount' => 'integer', 'products_amount' => 'integer', 'tips_amount' => 'integer', 'deductions_amount' => 'integer', 'total_amount' => 'integer'];
    }

    public function isLocked(): bool
    {
        return $this->status === self::APPROVED;
    }

    /** @return HasMany<BarberCommission, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(BarberCommission::class, 'statement_id');
    }

    /** @return HasMany<CommissionDeduction, $this> */
    public function deductions(): HasMany
    {
        return $this->hasMany(CommissionDeduction::class, 'statement_id');
    }

    /** @return BelongsTo<Barber, $this> */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class)->withTrashed();
    }
}
