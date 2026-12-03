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

    'gemini' => [
        'key'   => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),
    ],

    'guestlink' => [
        'stage_duration_minutes' => (int) env('HOTEL_STAGE_DURATION_MINUTES', 30),
        'wifi_ssid'              => env('HOTEL_WIFI_SSID', 'MadisonPark_Guest'),
        'wifi_password'          => env('HOTEL_WIFI_PASSWORD', 'luxurywelcome'),
        'cloudflare_tunnel_url'  => env('CLOUDFLARE_TUNNEL_URL', ''),
        'local_lan_ip'           => env('LOCAL_LAN_IP', ''),
        'cloud_url'              => env('APP_CLOUD_URL', 'https://guestlink-madison-park.onrender.com'),
    ],

];
