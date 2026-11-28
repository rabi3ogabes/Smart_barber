<?php

namespace App\Modules\Marketing\Jobs;

use App\Core\Tenancy\Models\Salon;
use App\Modules\Customer\Models\Customer;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Notification\NotificationService;
use App\Modules\Notification\Support\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\URL;

/**
 * Sends one batch of a campaign through the notification hub (which re-checks preferences and
 * consent per message and logs every one). Each recipient gets their variant's words with their
 * name and the offer code filled in, and a tracked link. The last batch marks the campaign sent.
 */
final class SendCampaignBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /**
     * @param  list<int>  $recipientIds
     */
    public function __construct(public readonly int $campaignId, public readonly array $recipientIds)
    {
        $this->onQueue('notifications');
    }

    public function handle(NotificationService $hub): void
    {
        $c = Campaign::query()->with('offerCode')->find($this->campaignId);
        if ($c === null || $c->status !== Campaign::SENDING) {
            return;
        }
        $salon = Salon::query()->findOrFail($c->salon_id);
        foreach (CampaignRecipient::query()->whereIn('id', $this->recipientIds)->where('status', 'queued')->get() as $r) {
            $customer = Customer::query()->find($r->customer_id);
            if ($customer === null) {
                $r->forceFill(['status' => 'suppressed', 'reason' => 'no_recipient'])->save();

                continue;
            }
            $content = $r->variant === 'B' && $c->variant_b !== null ? $c->variant_b : $c->content;
            $fill = ['name' => $customer->name, 'offer_code' => $c->offerCode->code ?? '', 'salon_name' => ''];
            $words = [];
            foreach (['ar', 'en'] as $lang) {
                $fill['salon_name'] = $salon->getTranslation('name', $lang);
                $words['title'][$lang] = TemplateRenderer::fill((string) ($content[$lang]['title'] ?? ''), $fill, $lang);
                $words['body'][$lang] = TemplateRenderer::fill((string) ($content[$lang]['body'] ?? ''), $fill, $lang);
            }
            $logs = $hub->send($customer, 'marketing.campaign', [
                'campaign' => $c->public_id,
                'title' => $words['title'],
                'body' => $words['body'],
                'offer_code' => $c->offerCode->code ?? '',
                'link' => URL::route('marketing.click', ['token' => $r->token]),
                'whatsapp_template' => $c->whatsapp_template,
                'whatsapp_params' => $c->whatsapp_params,
                'dedupe' => 'campaign:'.$c->public_id,
            ], [$c->channel], $c->id);
            $log = $logs[0] ?? null;
            $sent = $log !== null && $log->status !== 'suppressed';
            $r->forceFill([
                'status' => $sent ? 'sent' : 'suppressed',
                'reason' => $sent ? null : ($log->reason ?? 'not_sent'),
                'notification_log_id' => $log?->id,
                'sent_at' => $sent ? now() : null,
            ])->save();
        }
        if (! CampaignRecipient::query()->where('campaign_id', $c->id)->where('status', 'queued')->exists()) {
            Campaign::query()->whereKey($c->id)->where('status', Campaign::SENDING)->update(['status' => Campaign::SENT, 'sent_at' => now()]);
        }
    }
}
