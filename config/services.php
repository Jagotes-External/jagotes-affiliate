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

    'jagotes' => [
        // Tujuan tombol checkout di landing page affiliator. ?code=<referral_code> ditambahkan otomatis.
        'cpns_checkout_url' => env('JAGOTES_CPNS_CHECKOUT_URL', 'https://jagotes.id/cpns/checkout/?product_selected=lengkap'),
        'cpns_tryout_gratis_url' => env('JAGOTES_CPNS_TRYOUT_GRATIS_URL', 'https://portal-cpns.jagotes.id/tryout-room/215'),
        // Sementara: alihkan /u/{kode} ke /u/{kode}/cpns
        'biolink_redirect_cpns' => env('BIOLINK_REDIRECT_TO_CPNS', true),
        'cpns_price' => env('JAGOTES_CPNS_PRICE', 'Rp199.000'),
    ],

    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'key' => env('SUPABASE_KEY'),
    ],

];
