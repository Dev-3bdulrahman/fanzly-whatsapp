<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fanzly API Credentials & Base URL
    |--------------------------------------------------------------------------
    */
    'base_url' => env('FANZLY_BASE_URL', 'https://fanzly.net'),
    'api_token' => env('FANZLY_API_TOKEN', ''),
    'timeout' => (int) env('FANZLY_TIMEOUT', 30),
    'verify_ssl' => (bool) env('FANZLY_VERIFY_SSL', true),

    /*
    |--------------------------------------------------------------------------
    | Default Messaging & OTP Options
    |--------------------------------------------------------------------------
    */
    'default_country_code' => env('FANZLY_DEFAULT_COUNTRY_CODE', '+20'),
    'default_test_phone' => '',

    'otp' => [
        'length' => (int) env('FANZLY_OTP_LENGTH', 6),
        'numeric' => (bool) env('FANZLY_OTP_NUMERIC', true),
        'resend_cooldown' => (int) env('FANZLY_OTP_COOLDOWN', 60),
        'token_ttl' => (int) env('FANZLY_OTP_TOKEN_TTL', 900),
        'on_registration' => (bool) env('FANZLY_OTP_ON_REGISTRATION', false),
        'on_login' => (bool) env('FANZLY_OTP_ON_LOGIN', false),
        'on_reset' => (bool) env('FANZLY_OTP_ON_RESET', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Campaign Settings
    |--------------------------------------------------------------------------
    */
    'campaigns' => [
        'delay_ms' => (int) env('FANZLY_CAMPAIGN_DELAY_MS', 350),
        'use_queue' => (bool) env('FANZLY_CAMPAIGN_USE_QUEUE', false),
        'queue_name' => env('FANZLY_CAMPAIGN_QUEUE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Single-Page UI Routing & Automatic Settings Redirect
    |--------------------------------------------------------------------------
    */
    'route_prefix' => env('FANZLY_ROUTE_PREFIX', 'fanzly'),
    'settings_redirect_route' => env('FANZLY_SETTINGS_REDIRECT_ROUTE', 'fanzly-settings'),
    'route_middleware' => preg_split(
        '/\s*,\s*(?=[A-Za-z_\\\\])/',
        (string) env('FANZLY_ROUTE_MIDDLEWARE', 'web,auth'),
        -1,
        PREG_SPLIT_NO_EMPTY
    ) ?: ['web', 'auth'],
    'widget_middleware' => preg_split(
        '/\s*,\s*(?=[A-Za-z_\\\\])/',
        (string) env('FANZLY_WIDGET_MIDDLEWARE', 'web,throttle:10,1'),
        -1,
        PREG_SPLIT_NO_EMPTY
    ) ?: ['web', 'throttle:10,1'],
    'default_locale' => env('FANZLY_LOCALE', 'ar'),

    /*
    |--------------------------------------------------------------------------
    | Fallback JSON Storage (used if DB migrations have not been executed yet)
    |--------------------------------------------------------------------------
    */
    'fallback_storage_path' => storage_path('app/fanzly-settings.json'),
];
