<?php

namespace App\Modules\Marketing\Actions;

use App\Modules\Marketing\Models\AutomationRule;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Support\SegmentRules;

/**
 * Daily (inside a salon's tenancy): each active, approved reactivation rule becomes today's
 * campaign — customers whose last visit was at least `inactive_days` ago, minus anyone the rule
 * reached in the last `repeat_days` and anyone within the frequency cap. The rule's approval
 * stands for its daily campaigns; editing the rule clears it.
 */
final class RunAutomationRules
{
    public function __invoke(): int
    {
        $created = 0;
        foreach (AutomationRule::query()->where('is_active', true)->whereNotNull('approved_by')->get() as $rule) {
            if ($rule->last_run_at !== null && $rule->last_run_at->isToday()) {
                continue;
            }
            $b = $rule->blueprint;
            $campaign = Campaign::query()->create([
                'name' => $rule->name.' · '.now()->toDateString(),
                'channel' => $b['channel'],
                'content' => $b['content'],
                'whatsapp_template' => $b['whatsapp_template'] ?? null,
                'whatsapp_params' => $b['whatsapp_params'] ?? null,
                'offer_code_id' => $b['offer_code_id'] ?? null,
                'automation_rule_id' => $rule->id,
                'rules' => SegmentRules::validate(['match' => 'all', 'rules' => [['field' => 'inactive_days', 'op' => 'gte', 'value' => (int) ($rule->config['inactive_days'] ?? 45)]]]),
                'status' => Campaign::DRAFT,
                'created_by' => $rule->created_by,
            ]);
            $campaign->forceFill(['status' => Campaign::APPROVED, 'approved_by' => $rule->approved_by, 'approved_at' => now(), 'submitted_at' => now()])->save();
            $rule->forceFill(['last_run_at' => now()])->save();
            $created++;
        }

        return $created;
    }
}
