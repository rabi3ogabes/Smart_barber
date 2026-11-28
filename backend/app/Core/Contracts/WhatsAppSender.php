<?php

namespace App\Core\Contracts;

/**
 * A salon's own WhatsApp Business sender (official Cloud API): the business account, the phone
 * number it sends from, and its access token (decrypted only for the call).
 */
final readonly class WhatsAppSender
{
    public function __construct(public string $wabaId, public string $phoneNumberId, public string $accessToken) {}
}
