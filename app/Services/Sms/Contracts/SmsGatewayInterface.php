<?php

namespace App\Services\Sms\Contracts;

interface SmsGatewayInterface
{
    /**
     * Envoie un message texte au numéro de téléphone indiqué.
     *
     * @param  string $to   Numéro au format E.164 (ex: +22101234567)
     * @param  string $body Contenu du message
     * @return bool         true si envoyé avec succès
     * @throws \RuntimeException si l'envoi échoue
     */
    public function send(string $to, string $body): bool;
}
