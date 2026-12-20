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

    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => env('GOOGLE_REDIRECT_URI'),
    ],

    'turnstile' => [
        'site_key'   => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => env('TURNSTILE_VERIFY_URL', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
    ],

    /*
    | Google reCAPTCHA (aplikasi Android: login, register, lupa password)
    | - api_key_web : key web (AIza...) dipakai backend untuk verifikasi token
    | - site_key    : key id / site key yang dipasang di build.gradle.kts aplikasi
    | - project_id  : project Google Cloud pemilik key
    */
    'recaptcha' => [
        'api_key_web' => env('GOOGLE_RECAPTCHA_API_KEY_WEB'),
        'site_key'    => env('GOOGLE_RECAPTCHA_SITE_KEY'),
        'project_id'  => env('GOOGLE_RECAPTCHA_PROJECT_ID'),
        'secret_key'  => env('GOOGLE_RECAPTCHA_SECRET_KEY'),
        'verify_url'  => env('GOOGLE_RECAPTCHA_VERIFY_URL', 'https://www.google.com/recaptcha/api/siteverify'),
        'enterprise_url' => env('GOOGLE_RECAPTCHA_ENTERPRISE_URL', 'https://recaptchaenterprise.googleapis.com/v1'),
        // 0 = nonaktif (token valid langsung diterima). Isi 0.1 - 1.0 hanya bila
        // fingerprint aplikasi Android sudah terdaftar pada site key sehingga
        // skor risiko Google benar-benar mencerminkan perilaku user.
        'min_score'   => (float) env('GOOGLE_RECAPTCHA_MIN_SCORE', 0),
    ],

];
