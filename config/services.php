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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret' => env('RECAPTCHA_SECRET_KEY'),
        'min_score' => (float) env('RECAPTCHA_MIN_SCORE', 0.7),
    ],

    'properties_api' => [
        'url' => env('API_BASE_URL'),
        'key' => env('PROPERTIES_API_KEY'),
    ],

    'leads' => [
        'from' => env('LEADS_FROM_ADDRESS', 'leads@casacredito.com'),
        'reply_to' => env('LEADS_REPLY_TO', 'info@casacredito.com'),
        // Comma-separated list of addresses that receive verified leads.
        'recipients' => array_filter(array_map('trim', explode(',', env('LEADS_RECIPIENTS', 'info@casacredito.com')))),
        // Comma-separated list of addresses for leads flagged as bots (optional;
        // when empty they go to the regular recipients tagged as [Bot]).
        'bot_recipients' => array_filter(array_map('trim', explode(',', env('LEADS_BOT_RECIPIENTS', '')))),
    ],

];
