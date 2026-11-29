<?php

namespace App\Modules\Notification\Providers;

use App\Core\Contracts\WhatsAppProvider;
use App\Core\Contracts\WhatsAppSender;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The official WhatsApp Business Platform (Meta Cloud API), as the salon's own sender. Template
 * messages for anything the business starts; free-form text only inside the 24-hour window
 * (enforced by the router before this is called).
 */
final class CloudApiWhatsAppProvider implements WhatsAppProvider
{
    public function __construct(private readonly string $version = 'v21.0') {}

    public function name(): string
    {
        return 'whatsapp_cloud';
    }

    public function sendTemplate(WhatsAppSender $from, string $toPhone, string $templateName, string $language, array $bodyParameters = []): string
    {
        $template = ['name' => $templateName, 'language' => ['code' => $language]];
        if ($bodyParameters !== []) {
            $template['components'] = [['type' => 'body', 'parameters' => array_map(fn (string $v) => ['type' => 'text', 'text' => $v], $bodyParameters)]];
        }

        return $this->message($from, ['messaging_product' => 'whatsapp', 'to' => $toPhone, 'type' => 'template', 'template' => $template]);
    }

    public function sendText(WhatsAppSender $from, string $toPhone, string $text): string
    {
        return $this->message($from, ['messaging_product' => 'whatsapp', 'to' => $toPhone, 'type' => 'text', 'text' => ['body' => $text, 'preview_url' => false]]);
    }

    public function templates(WhatsAppSender $from): array
    {
        $out = [];
        $url = "https://graph.facebook.com/{$this->version}/{$from->wabaId}/message_templates";
        $query = ['limit' => 100, 'fields' => 'name,language,category,status,components'];
        for ($page = 0; $page < 20 && $url !== null; $page++) {
            $res = Http::withToken($from->accessToken)->timeout(15)->get($url, $query);
            if (! $res->successful()) {
                throw new RuntimeException('WhatsApp templates '.$res->status().': '.mb_substr($res->body(), 0, 300));
            }
            foreach ((array) $res->json('data', []) as $t) {
                $out[] = [
                    'name' => (string) ($t['name'] ?? ''),
                    'language' => (string) ($t['language'] ?? ''),
                    'category' => strtolower((string) ($t['category'] ?? '')),
                    'status' => strtolower((string) ($t['status'] ?? '')),
                    'components' => (array) ($t['components'] ?? []),
                ];
            }
            $next = $res->json('paging.next');
            // Only ever send the access token back to the Graph API (Phase 15 audit, SEC-07).
            $url = is_string($next) && parse_url($next, PHP_URL_SCHEME) === 'https' && parse_url($next, PHP_URL_HOST) === 'graph.facebook.com' ? $next : null;
            $query = [];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function message(WhatsAppSender $from, array $payload): string
    {
        $res = Http::withToken($from->accessToken)->timeout(15)
            ->post("https://graph.facebook.com/{$this->version}/{$from->phoneNumberId}/messages", $payload);
        if (! $res->successful()) {
            throw new RuntimeException('WhatsApp '.$res->status().': '.mb_substr((string) $res->json('error.message', $res->body()), 0, 300));
        }

        return (string) $res->json('messages.0.id');
    }
}
