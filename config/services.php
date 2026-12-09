<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Capa 2 de códigos postales: consulta en línea opcional (SEPOMEX comunitario con respaldo Zippopotam MX).
    // Vacío = solo catálogo local + captura manual. Usa {cp} como marcador.
    'postal_codes' => [
        'url' => env('POSTAL_CODE_API_URL', 'https://sepomex.kurenn.dev/api/v1/zip_codes?zip_code={cp}&per_page=100'),
        'fallback_url' => env('POSTAL_CODE_FALLBACK_URL', 'https://api.zippopotam.us/mx/{cp}'),
        'token' => env('POSTAL_CODE_API_TOKEN', ''),
        'timeout' => (float) env('POSTAL_CODE_API_TIMEOUT', 4.0),
        'ca_bundle' => env('POSTAL_CODE_CA_BUNDLE', ''),
    ],
];
