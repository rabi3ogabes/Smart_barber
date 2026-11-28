<?php

namespace App\Modules\Marketing\Actions;

use App\Core\Audit\AuditLogger;
use App\Core\Authorization\Access;
use App\Core\Authorization\PermissionCatalog;
use App\Core\Exceptions\AppException;
use App\Core\Exceptions\ErrorCode;
use App\Core\Identity\Models\User;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\Segment;
use App\Modules\Marketing\Support\SegmentRules;
use App\Modules\Notification\Models\WhatsAppTemplate;

/**
 * The campaign workflow (ADR-016): authors draft and submit; someone else with campaign.approve
 * approves (the salon owner may approve their own); a rejection returns it to draft with a
 * reason; nothing is sent without an approval. The audience rules are frozen at submission.
 */
final class ManageCampaigns
{
    public function submit(Campaign $c, User $by): Campaign
    {
        $this->assertStatus($c, [Campaign::DRAFT]);
        $this->assertComplete($c);
        $rules = $c->segment_id !== null ? Segment::query()->findOrFail($c->segment_id)->rules : ($c->rules ?? ['match' => 'all', 'rules' => []]);
        $c->forceFill(['status' => Campaign::PENDING, 'rules' => SegmentRules::validate($rules), 'submitted_at' => now(), 'rejection_reason' => null])->save();
        AuditLogger::record('campaign.submitted', $c, [], ['status' => Campaign::PENDING], $c->salon_id, $by);

        return $c;
    }

    public function approve(Campaign $c, User $by): Campaign
    {
        $this->assertStatus($c, [Campaign::PENDING]);
        if (Access::scope($by, 'campaign.approve') === null) {
            throw new AppException(ErrorCode::Forbidden);
        }
        $isOwner = in_array(PermissionCatalog::OWNER, Access::roles($by), true);
        if ($c->created_by === $by->id && ! $isOwner) {
            throw new AppException(ErrorCode::CampaignSelfApproval);
        }
        $c->forceFill(['status' => Campaign::APPROVED, 'approved_by' => $by->id, 'approved_at' => now()])->save();
        AuditLogger::record('campaign.approved', $c, ['status' => Campaign::PENDING], ['status' => Campaign::APPROVED], $c->salon_id, $by);

        return $c;
    }

    public function reject(Campaign $c, User $by, string $reason): Campaign
    {
        $this->assertStatus($c, [Campaign::PENDING]);
        if (Access::scope($by, 'campaign.approve') === null) {
            throw new AppException(ErrorCode::Forbidden);
        }
        $c->forceFill(['status' => Campaign::DRAFT, 'rejection_reason' => $reason, 'submitted_at' => null])->save();
        AuditLogger::record('campaign.rejected', $c, ['status' => Campaign::PENDING], ['status' => Campaign::DRAFT, 'reason' => $reason], $c->salon_id, $by);

        return $c;
    }

    /** Stops a campaign that hasn't finished; messages already sent stay sent. */
    public function cancel(Campaign $c, User $by): Campaign
    {
        $this->assertStatus($c, [Campaign::DRAFT, Campaign::PENDING, Campaign::APPROVED, Campaign::SENDING]);
        $c->forceFill(['status' => Campaign::CANCELLED])->save();
        $c->recipients()->where('status', 'queued')->update(['status' => 'suppressed', 'reason' => 'cancelled']);
        AuditLogger::record('campaign.cancelled', $c, [], ['status' => Campaign::CANCELLED], $c->salon_id, $by);

        return $c;
    }

    public function assertComplete(Campaign $c): void
    {
        $missing = [];
        if (! in_array($c->channel, Campaign::CHANNELS, true)) {
            $missing[] = 'channel';
        }
        if ($c->channel === 'whatsapp') {
            $approved = $c->whatsapp_template !== null && WhatsAppTemplate::query()->where('name', $c->whatsapp_template)->where('status', 'approved')->exists();
            if (! $approved) {
                $missing[] = 'whatsapp_template';
            }
        } else {
            foreach ([$c->content, $c->variant_b] as $i => $content) {
                if ($i === 1 && $content === null) {
                    continue;
                }
                foreach (['ar', 'en'] as $lang) {
                    if (trim((string) ($content[$lang]['title'] ?? '')) === '' || trim((string) ($content[$lang]['body'] ?? '')) === '') {
                        $missing[] = ($i === 1 ? 'variant_b.' : 'content.').$lang;
                    }
                }
            }
        }
        if ($c->offer_code_id !== null && ! ($c->offerCode !== null && $c->offerCode->is_active && ($c->offerCode->ends_at === null || $c->offerCode->ends_at->isFuture()))) {
            $missing[] = 'offer_code';
        }
        if ($missing !== []) {
            throw new AppException(ErrorCode::CampaignIncomplete, errors: array_fill_keys($missing, [ErrorCode::CampaignIncomplete->message()]));
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    private function assertStatus(Campaign $c, array $allowed): void
    {
        if (! in_array($c->status, $allowed, true)) {
            throw new AppException(ErrorCode::CampaignInvalidTransition);
        }
    }
}
