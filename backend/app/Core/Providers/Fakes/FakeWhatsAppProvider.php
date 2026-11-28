<?php

namespace App\Core\Providers\Fakes;

use App\Core\Contracts\WhatsAppProvider;
use App\Core\Contracts\WhatsAppSender;
use Illuminate\Support\Str;

/** Development and tests: records what would be sent; templates can be set by a test. */
final class FakeWhatsAppProvider implements WhatsAppProvider
{
    /** @var list<array{from: string, to: string, template: string|null, language: string|null, parameters: list<string>, text: string|null}> */
    public array $sent = [];

    /** @var list<array{name: string, language: string, category: string, status: string, components: array<int, mixed>}> */
    public array $templates = [];

    public function name(): string
    {
        return 'fake_whatsapp';
    }

    public function sendTemplate(WhatsAppSender $from, string $toPhone, string $templateName, string $language, array $bodyParameters = []): string
    {
        $this->sent[] = ['from' => $from->phoneNumberId, 'to' => $toPhone, 'template' => $templateName, 'language' => $language, 'parameters' => $bodyParameters, 'text' => null];

        return 'wamid.fake.'.Str::ulid();
    }

    public function sendText(WhatsAppSender $from, string $toPhone, string $text): string
    {
        $this->sent[] = ['from' => $from->phoneNumberId, 'to' => $toPhone, 'template' => null, 'language' => null, 'parameters' => [], 'text' => $text];

        return 'wamid.fake.'.Str::ulid();
    }

    public function templates(WhatsAppSender $from): array
    {
        return $this->templates;
    }
}
