<?php

namespace App\Modules\Marketing\Actions;

use App\Core\Settings\Settings;
use App\Core\Tenancy\Models\Salon;
use App\Modules\Marketing\Jobs\SendCampaignBatch;
use App\Modules\Marketing\Models\AutomationRule;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Marketing\Support\SegmentRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Every minute (inside a salon's tenancy): approved campaigns that are due start sending. The
 * frozen audience is evaluated now; anyone who got a marketing message within the campaign's
 * frequency cap (any campaign) is recorded as `capped` and skipped; an automated campaign also
 * skips people its rule reached recently. The rest are queued, split A/B when there is a
 * variant, and sent in throttled batches (setting `marketing.batch_size`, `marketing.batch_delay_seconds`).
 */
final class DispatchCampaigns
{
    public function __invoke(Salon $salon): int
    {
        $started = 0;
        $due = Campaign::query()->where('status', Campaign::APPROVED)
            ->where(fn ($q) => $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()))->pluck('id');
        foreach ($due as $id) {
            $campaign = DB::transaction(function () use ($id) {
                $c = Campaign::query()->lockForUpdate()->find($id);
                if ($c === null || $c->status !== Campaign::APPROVED) {
                    return null;
                }
                $c->forceFill(['status' => Campaign::SENDING, 'sending_started_at' => now()])->save();

                return $c;
            });
            if ($campaign !== null) {
                $this->start($salon, $campaign);
                $started++;
            }
        }

        return $started;
    }

    private function start(Salon $salon, Campaign $c): void
    {
        $since = now()->subDays(max(0, $c->frequency_cap_days));
        $repeatDays = $c->automation_rule_id === null ? null : (int) (AutomationRule::query()->find($c->automation_rule_id)->config['repeat_days'] ?? 90);

        SegmentRules::query($c->rules ?? ['match' => 'all', 'rules' => []])->select('customers.id')->orderBy('customers.id')
            ->chunk(500, function ($chunk) use ($c, $since, $repeatDays) {
                $ids = $chunk->pluck('id')->all();
                $recent = CampaignRecipient::query()->whereIn('customer_id', $ids)->whereIn('status', ['queued', 'sent'])
                    ->where('campaign_id', '!=', $c->id)
                    ->where(fn ($q) => $q->where('sent_at', '>=', $since)->orWhere(fn ($w) => $w->whereNull('sent_at')->where('created_at', '>=', $since)))
                    ->pluck('customer_id')->flip();
                $ruleRecent = $repeatDays === null ? collect() : CampaignRecipient::query()->whereIn('customer_id', $ids)->where('status', 'sent')
                    ->where('sent_at', '>=', now()->subDays($repeatDays))
                    ->whereIn('campaign_id', Campaign::query()->where('automation_rule_id', $c->automation_rule_id)->where('id', '!=', $c->id)->select('id'))
                    ->pluck('customer_id')->flip();
                $rows = [];
                foreach ($ids as $customerId) {
                    $capped = $recent->has($customerId) || $ruleRecent->has($customerId);
                    $rows[] = [
                        'salon_id' => $c->salon_id,
                        'campaign_id' => $c->id,
                        'customer_id' => $customerId,
                        'variant' => $c->variant_b !== null && crc32($c->public_id.':'.$customerId) % 2 === 1 ? 'B' : 'A',
                        'status' => $capped ? 'capped' : 'queued',
                        'reason' => $capped ? 'frequency_cap' : null,
                        'token' => Str::random(32),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                CampaignRecipient::query()->insertOrIgnore($rows);
            });

        $size = max(1, (int) Settings::get($salon, 'marketing.batch_size', 50));
        $delay = max(0, (int) Settings::get($salon, 'marketing.batch_delay_seconds', 60));
        $batch = 0;
        CampaignRecipient::query()->where('campaign_id', $c->id)->where('status', 'queued')->orderBy('id')->select('id')
            ->chunk($size, function ($chunk) use ($c, $delay, &$batch) {
                SendCampaignBatch::dispatch($c->id, $chunk->pluck('id')->all())->delay(now()->addSeconds($batch * $delay));
                $batch++;
            });
        if ($batch === 0) {
            $c->forceFill(['status' => Campaign::SENT, 'sent_at' => now()])->save();
        }
    }
}
