<?php

namespace App\Core\Providers\Sms;

use App\Core\Contracts\SmsProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Twilio Messages API (ADR-020, audit REL-05). Called only from queued jobs (rule 9); a failure throws so the
 * job retries with backoff. The auth token stays on the server.
 */
final class TwilioSmsProvider implements SmsProvider
{
    public function __construct(
        private readonly string $accountSid,
        private readonly string $authToken,
        private readonly string $messagingServiceSid = '',
        private readonly string $from = '',
    ) {
        if ($accountSid === '' || $authToken === '' || ($messagingServiceSid === '' && $from === '')) {
            throw new RuntimeException('Twilio needs TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN and a messaging service SID or sender.');
        }
    }

    public function send(string $phone, string $message): string
    {
        $form = ['To' => $phone, 'Body' => $message];
        $form += $this->messagingServiceSid !== '' ? ['MessagingServiceSid' => $this->messagingServiceSid] : ['From' => $this->from];

        $res = Http::asForm()->withBasicAuth($this->accountSid, $this->authToken)->timeout(15)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", $form);

        if (! $res->successful() || ! is_string($res->json('sid'))) {
            // Twilio's error code and message only — never the phone or the body (it holds the code).
            throw new RuntimeException('Twilio SMS failed: HTTP '.$res->status().' code '.(string) $res->json('code').' '.(string) $res->json('message'));
        }

        return (string) $res->json('sid');
    }
}
