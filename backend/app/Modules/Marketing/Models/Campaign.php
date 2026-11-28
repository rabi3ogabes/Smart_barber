<?php

namespace App\Modules\Marketing\Models;

use App\Core\Support\HasPublicId;
use App\Core\Tenancy\BelongsToSalon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A marketing send. draft → pending_approval → approved → sending → sent (or cancelled); a
 * rejected one goes back to draft. Its audience rules are frozen when it is submitted, so what
 * the approver saw is what is sent.
 *
 * @property int $id
 * @property string $public_id
 * @property int $salon_id
 * @property string $name
 * @property string $channel
 * @property array<string, array{title: string, body: string}> $content
 * @property array<string, array{title: string, body: string}>|null $variant_b
 * @property string|null $whatsapp_template
 * @property list<string>|null $whatsapp_params
 * @property int|null $segment_id
 * @property array{match: string, rules: list<array{field: string, op: string, value: mixed}>}|null $rules
 * @property int|null $offer_code_id
 * @property int|null $automation_rule_id
 * @property Carbon|null $scheduled_at
 * @property string $status
 * @property int $created_by
 * @property Carbon|null $submitted_at
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property string|null $rejection_reason
 * @property Carbon|null $sending_started_at
 * @property Carbon|null $sent_at
 * @property int $frequency_cap_days
 * @property int $attribution_days
 * @property Carbon $created_at
 * @property-read OfferCode|null $offerCode
 * @property-read Segment|null $segment
 */
class Campaign extends Model
{
    use BelongsToSalon, HasPublicId;

    public const DRAFT = 'draft';

    public const PENDING = 'pending_approval';

    public const APPROVED = 'approved';

    public const SENDING = 'sending';

    public const SENT = 'sent';

    public const CANCELLED = 'cancelled';

    public const CHANNELS = ['in_app', 'push', 'email', 'whatsapp', 'sms'];

    protected $fillable = [
        'name', 'channel', 'content', 'variant_b', 'whatsapp_template', 'whatsapp_params', 'segment_id', 'rules', 'offer_code_id',
        'automation_rule_id', 'scheduled_at', 'status', 'created_by', 'frequency_cap_days', 'attribution_days',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'variant_b' => 'array',
            'whatsapp_params' => 'array',
            'rules' => 'array',
            'scheduled_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'sending_started_at' => 'datetime',
            'sent_at' => 'datetime',
            'frequency_cap_days' => 'integer',
            'attribution_days' => 'integer',
        ];
    }

    /** @return HasMany<CampaignRecipient, $this> */
    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    /** @return BelongsTo<OfferCode, $this> */
    public function offerCode(): BelongsTo
    {
        return $this->belongsTo(OfferCode::class);
    }

    /** @return BelongsTo<Segment, $this> */
    public function segment(): BelongsTo
    {
        return $this->belongsTo(Segment::class);
    }

    public function isEditable(): bool
    {
        return $this->status === self::DRAFT;
    }
}
