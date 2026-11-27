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

    // Groq: used only to sort questions Ate Ally's keyword rules miss
    // (App\Services\HelperAi). Off unless the admin turns it on in Settings.
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
        'timeout' => (int) env('GROQ_TIMEOUT', 6),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Clean map pictures for the passenger route map (free key from
    // carto.com/basemaps/apikey). Without a key the map uses OpenStreetMap.
    'carto' => [
        'key' => env('CARTO_KEY'),
    ],

    // The Android app (a Trusted Web Activity: this site in a Chrome window
    // with its own icon). The APK is uploaded to public/downloads; until it
    // is there, nothing on the site offers it. ANDROID_SHA256 is the signing
    // certificate's SHA-256 fingerprint (public, not a secret): it lets the
    // app open the site full screen, without an address bar.
    'android' => [
        'package' => env('ANDROID_PACKAGE', 'site.byahengpabama.app'),
        'sha256' => array_values(array_filter(array_map('trim', explode(',', (string) env('ANDROID_SHA256', ''))))),
        'apk' => 'downloads/ByahengPabama.apk',
        // The native app (mobile/) asks /api/v1/app for this: an app whose
        // versionCode is lower is told to update.
        'min_version' => (int) env('ANDROID_MIN_VERSION', 1),
    ],

];
