<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Driver SMS/WhatsApp
    |--------------------------------------------------------------------------
    | Drivers disponibles : log, twilio, africastalking
    | - log          : journalise uniquement (dev / test)
    | - twilio       : Twilio REST API (SMS + WhatsApp)
    | - africastalking : Africa's Talking API (SMS uniquement)
    */
    'driver' => env('SMS_DRIVER', 'log'),

    'twilio' => [
        'sid'           => env('TWILIO_SID'),
        'token'         => env('TWILIO_TOKEN'),
        'from'          => env('TWILIO_FROM'),
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),
    ],

    'africastalking' => [
        'username' => env('AT_USERNAME'),
        'api_key'  => env('AT_API_KEY'),
        'from'     => env('AT_FROM'),
    ],
];
