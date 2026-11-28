<?php

namespace App\Modules\Notification\Jobs;

use App\Core\Contracts\WhatsAppProvider;
use App\Core\Contracts\WhatsAppSender;
use App\Modules\Notification\Models\WhatsAppAccount;
use App\Modules\Notification\Models\WhatsAppTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Pulls the salon's message templates from Meta and mirrors them (name, language, category,
 * status, components). A successful sync also proves the credentials work, so a pending account
 * becomes active; a failure leaves it pending with nothing sent.
 */
final class SyncWhatsAppTemplates implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly int $accountId)
    {
        $this->onQueue('notifications');
    }

    public function handle(WhatsAppProvider $provider): void
    {
        $account = WhatsAppAccount::query()->find($this->accountId);
        if ($account === null || $account->status === 'disabled') {
            return;
        }
        $templates = $provider->templates(new WhatsAppSender($account->waba_id, $account->phone_number_id, $account->credentials));
        $now = now();
        $keep = [];
        foreach ($templates as $t) {
            if ($t['name'] === '' || $t['language'] === '') {
                continue;
            }
            $row = WhatsAppTemplate::query()->updateOrCreate(
                ['whatsapp_account_id' => $account->id, 'name' => $t['name'], 'language' => $t['language']],
                ['category' => $t['category'], 'status' => $t['status'], 'components' => $t['components'], 'body_params' => self::bodyParams($t['components']), 'synced_at' => $now],
            );
            $keep[] = $row->id;
        }
        WhatsAppTemplate::query()->where('whatsapp_account_id', $account->id)->whereNotIn('id', $keep === [] ? [0] : $keep)->delete();
        $account->forceFill(['status' => 'active', 'templates_synced_at' => $now])->save();
    }

    public function failed(Throwable $e): void
    {
        report($e);
    }

    /**
     * Number of {{n}} placeholders in the template body.
     *
     * @param  array<int, mixed>  $components
     */
    public static function bodyParams(array $components): int
    {
        foreach ($components as $c) {
            if (is_array($c) && strtoupper((string) ($c['type'] ?? '')) === 'BODY') {
                preg_match_all('/\{\{\s*\d+\s*\}\}/', (string) ($c['text'] ?? ''), $m);

                return count(array_unique($m[0]));
            }
        }

        return 0;
    }
}
