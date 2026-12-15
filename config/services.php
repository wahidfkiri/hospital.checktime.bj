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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
     | Mailtrap — envoi transactionnel par API HTTP.
     |
     | transport : 'sandbox' capture les messages dans une boîte de test et ne
     |             les délivre jamais ; 'send' procède à l'envoi réel et exige
     |             un domaine d'expédition vérifié chez Mailtrap.
     */
    'mailtrap' => [
        'token' => env('MAILTRAP_API_TOKEN'),
        'transport' => env('MAILTRAP_TRANSPORT', 'sandbox'),
        'inbox_id' => env('MAILTRAP_INBOX_ID'),
        'account_id' => env('MAILTRAP_ACCOUNT_ID'),
        'timeout' => env('MAILTRAP_TIMEOUT', 30),
        'category' => env('MAILTRAP_CATEGORY', 'Checktime Hopital'),

        /*
         | Débit. Les envois en masse (un message par membre du personnel)
         | dépassent la limite des plans d'entrée de gamme dès le deuxième
         | message. `min_interval_ms` espace les appels, `max_retries` réessaie
         | avec une attente croissante si la limite est malgré tout atteinte.
         */
        'min_interval_ms' => env('MAILTRAP_MIN_INTERVAL_MS', 1200),
        'max_retries' => env('MAILTRAP_MAX_RETRIES', 3),
        'from' => [
            'address' => env('MAILTRAP_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
            'name' => env('MAILTRAP_FROM_NAME', env('MAIL_FROM_NAME')),
        ],
    ],

    'zones' => [
    'base_url' => env('CHECKTIME_BASE_URL', 'http://195.110.34.126:8080'),
    'sync_interval' => env('ZONES_SYNC_INTERVAL', 3600), // 1 heure
    'client_sync_interval' => env('ZONES_CLIENT_SYNC_INTERVAL', 3600), // 1 heure par client
    'batch_size' => env('ZONES_BATCH_SIZE', 100),
    'max_pages' => env('ZONES_MAX_PAGES', 50),
    'cleanup_days' => env('ZONES_CLEANUP_DAYS', 7),
],

];
