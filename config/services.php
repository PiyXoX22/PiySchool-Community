<?php

return [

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

    /*
    |--------------------------------------------------------------------------
    | Optional Self-Hosted WhatsApp Gateway (Community Edition)
    |--------------------------------------------------------------------------
    | Disabled by default. Schools may optionally configure their own gateway.
    */
    'whatsapp' => [
        'url' => env('WHATSAPP_API_URL'),
        'api_key' => env('WHATSAPP_API_KEY'),
        'anti_ban' => [
            'enabled' => env('WHATSAPP_ANTI_BAN_ENABLED', true),
            'min_delay' => (int) env('WHATSAPP_MIN_DELAY_SECONDS', 2),
            'max_delay' => (int) env('WHATSAPP_MAX_DELAY_SECONDS', 6),
            'rate_limit_per_minute' => (int) env('WHATSAPP_RATE_LIMIT_PER_MINUTE', 15),
            'rate_limit_per_hour' => (int) env('WHATSAPP_RATE_LIMIT_PER_HOUR', 200),
            'enable_spintax' => env('WHATSAPP_ENABLE_SPINTAX', true),
            'enable_unique_fingerprint' => env('WHATSAPP_ENABLE_UNIQUE_FINGERPRINT', true),
        ],
        'channels' => [
            'account_credentials' => env('WA_NOTIF_CREDENTIALS_ENABLED', false),
            'attendance_alerts' => env('WA_NOTIF_ATTENDANCE_ENABLED', false),
            'library_overdue' => env('WA_NOTIF_LIBRARY_ENABLED', false),
        ],
    ],

];
