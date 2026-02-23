<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Gateway Twilio via HTTP natif (pas de SDK).
 * Supporte SMS et WhatsApp (même API, préfixe "whatsapp:").
 * Activer via SMS_DRIVER=twilio dans .env.
 */
class TwilioGateway implements SmsGatewayInterface
{
    private string $sid;
    private string $token;
    private string $from;
    private ?string $whatsappFrom;

    public function __construct()
    {
        $this->sid          = (string) config('sms.twilio.sid', '');
        $this->token        = (string) config('sms.twilio.token', '');
        $this->from         = (string) config('sms.twilio.from', '');
        $this->whatsappFrom = config('sms.twilio.whatsapp_from');
    }

    /**
     * Envoie un SMS via l'API Twilio.
     */
    public function send(string $to, string $body): bool
    {
        return $this->dispatch($this->from, $to, $body);
    }

    /**
     * Envoie un message WhatsApp via l'API Twilio.
     * Le numéro expéditeur et destinataire sont préfixés "whatsapp:".
     */
    public function sendWhatsApp(string $to, string $body): bool
    {
        $from = $this->whatsappFrom ?: $this->from;

        return $this->dispatch(
            'whatsapp:' . $from,
            'whatsapp:' . $to,
            $body
        );
    }

    private function dispatch(string $from, string $to, string $body): bool
    {
        if (empty($this->sid) || empty($this->token)) {
            throw new RuntimeException('Twilio: TWILIO_SID et TWILIO_TOKEN requis dans .env');
        }

        $url = sprintf(
            'https://api.twilio.com/2010-04-01/Accounts/%s/Messages.json',
            $this->sid
        );

        $response = Http::withBasicAuth($this->sid, $this->token)
            ->asForm()
            ->post($url, [
                'From' => $from,
                'To'   => $to,
                'Body' => $body,
            ]);

        if ($response->failed()) {
            $error = $response->json('message') ?? $response->body();
            throw new RuntimeException('Twilio error: ' . $error);
        }

        return true;
    }
}
