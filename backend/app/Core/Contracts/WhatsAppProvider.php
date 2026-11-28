<?php

namespace App\Core\Contracts;

/**
 * Official WhatsApp Business Platform (Cloud API, or an official BSP with the same model). Every
 * call is made as the salon's own sender. Outside the 24-hour customer-service window only
 * approved templates may be sent; callers enforce that (ADR-016).
 */
interface WhatsAppProvider
{
    public function name(): string;

    /**
     * @param  list<string>  $bodyParameters  values for {{1}}, {{2}}, … in order
     * @return string Provider message id (wamid)
     */
    public function sendTemplate(WhatsAppSender $from, string $toPhone, string $templateName, string $language, array $bodyParameters = []): string;

    /** A free-form reply — only inside the 24-hour window. */
    public function sendText(WhatsAppSender $from, string $toPhone, string $text): string;

    /**
     * The sender's message templates as Meta reports them.
     *
     * @return list<array{name: string, language: string, category: string, status: string, components: array<int, mixed>}>
     */
    public function templates(WhatsAppSender $from): array;
}
