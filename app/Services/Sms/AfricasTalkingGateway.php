<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Gateway Africa's Talking via HTTP natif (pas de SDK).
 * SMS uniquement. Pour WhatsApp, utiliser TwilioGateway.
 * Activer via SMS_DRIVER=africastalking dans .env.
 */
class AfricasTalkingGateway implements SmsGatewayInterface
{
    private string $username;
    private string $apiKey;
    private ?string $from;

    public function __construct()
    {
        $this->username = (string) config('sms.africastalking.username', '');
        $this->apiKey   = (string) config('sms.africastalking.api_key', '');
        $this->from     = config('sms.africastalking.from');
    }

    public function send(string $to, string $body): bool
    {
        if (empty($this->username) || empty($this->apiKey)) {
            throw new RuntimeException('Africa\'s Talking: AT_USERNAME et AT_API_KEY requis dans .env');
        }

        $payload = [
            'username' => $this->username,
            'to'       => $to,
            'message'  => $body,
        ];

        if ($this->from) {
            $payload['from'] = $this->from;
        }

        $response = Http::withHeaders([
            'apiKey' => $this->apiKey,
            'Accept' => 'application/json',
        ])->asForm()->post('https://api.africastalking.com/version1/messaging', $payload);

        if ($response->failed()) {
            throw new RuntimeException('Africa\'s Talking error: ' . $response->body());
        }

        $data = $response->json();

        // La réponse AT contient SMSMessageData.Recipients[].status
        $recipients = $data['SMSMessageData']['Recipients'] ?? [];
        if (empty($recipients)) {
            throw new RuntimeException('Africa\'s Talking: aucun destinataire traité.');
        }

        $firstStatus = $recipients[0]['status'] ?? '';
        if (! in_array($firstStatus, ['Success', 'success'], true)) {
            throw new RuntimeException('Africa\'s Talking: envoi échoué — ' . $firstStatus);
        }

        return true;
    }
}
