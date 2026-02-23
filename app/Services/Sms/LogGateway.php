<?php

namespace App\Services\Sms;

use App\Services\Sms\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Log;

/**
 * Gateway de développement : journalise uniquement, n'envoie rien.
 * Activer via SMS_DRIVER=log dans .env.
 */
class LogGateway implements SmsGatewayInterface
{
    public function send(string $to, string $body): bool
    {
        Log::info('[SmsService][log] Message journalisé (non envoyé)', [
            'to'   => $to,
            'body' => $body,
        ]);

        return true;
    }
}
