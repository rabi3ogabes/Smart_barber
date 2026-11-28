<?php

namespace App\Modules\Marketing\Support;

use App\Core\Identity\Models\User;
use App\Modules\Catalog\Models\Service;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\OfferCode;
use App\Modules\Marketing\Models\OfferCodeRedemption;
use App\Modules\Marketing\Models\Segment;

final class CampaignPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function campaign(Campaign $c): array
    {
        $names = User::query()->whereIn('id', array_filter([$c->created_by, $c->approved_by]))->pluck('name', 'id');

        return [
            'id' => $c->public_id,
            'name' => $c->name,
            'channel' => $c->channel,
            'status' => $c->status,
            'content' => $c->content,
            'variant_b' => $c->variant_b,
            'whatsapp_template' => $c->whatsapp_template,
            'whatsapp_params' => $c->whatsapp_params ?? [],
            'segment' => $c->segment_id === null ? null : Segment::query()->whereKey($c->segment_id)->value('public_id'),
            'rules' => $c->rules,
            'offer_code' => $c->offer_code_id === null ? null : OfferCode::query()->whereKey($c->offer_code_id)->value('public_id'),
            'automated' => $c->automation_rule_id !== null,
            'scheduled_at' => $c->scheduled_at?->toIso8601ZuluString(),
            'frequency_cap_days' => $c->frequency_cap_days,
            'attribution_days' => $c->attribution_days,
            'created_by' => $names[$c->created_by] ?? null,
            'created_by_id' => $c->created_by,
            'approved_by' => $c->approved_by === null ? null : ($names[$c->approved_by] ?? null),
            'approved_at' => $c->approved_at?->toIso8601ZuluString(),
            'rejection_reason' => $c->rejection_reason,
            'sent_at' => $c->sent_at?->toIso8601ZuluString(),
            'created_at' => $c->created_at->toIso8601ZuluString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function offer(OfferCode $o): array
    {
        return [
            'id' => $o->public_id,
            'code' => $o->code,
            'calc' => $o->calc,
            'value' => $o->value,
            'max_uses' => $o->max_uses,
            'per_customer_limit' => $o->per_customer_limit,
            'service_ids' => $o->service_ids === null ? null : Service::query()->whereIn('id', $o->service_ids)->pluck('public_id')->all(),
            'starts_at' => $o->starts_at?->toIso8601ZuluString(),
            'ends_at' => $o->ends_at?->toIso8601ZuluString(),
            'is_active' => $o->is_active,
            'uses' => OfferCodeRedemption::query()->where('offer_code_id', $o->id)->distinct()->count('pos_order_id'),
        ];
    }
}
