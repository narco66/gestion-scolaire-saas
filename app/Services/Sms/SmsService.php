<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsGatewayInterface;

/**
 * Service SMS/WhatsApp unifié — résout le gateway selon SMS_DRIVER.
 *
 * Drivers disponibles : log (défaut), twilio, africastalking
 * WhatsApp uniquement via Twilio ; les autres drivers tombent en fallback SMS.
 */
class SmsService
{
    private SmsGatewayInterface $gateway;

    public function __construct()
    {
        $this->gateway = match ((string) config('sms.driver', 'log')) {
            'twilio'         => new TwilioGateway(),
            'africastalking' => new AfricasTalkingGateway(),
            default          => new LogGateway(),
        };
    }

    /**
     * Envoie un SMS.
     *
     * @throws \RuntimeException si l'envoi échoue
     */
    public function sendSms(string $to, string $body): bool
    {
        return $this->gateway->send($to, $body);
    }

    /**
     * Envoie un message WhatsApp.
     * Utilise l'API WhatsApp de Twilio si le driver est 'twilio',
     * sinon envoie un SMS classique (fallback).
     *
     * @throws \RuntimeException si l'envoi échoue
     */
    public function sendWhatsApp(string $to, string $body): bool
    {
        if ($this->gateway instanceof TwilioGateway) {
            return $this->gateway->sendWhatsApp($to, $body);
        }

        // Fallback : SMS standard pour les autres drivers
        return $this->gateway->send($to, $body);
    }
}
