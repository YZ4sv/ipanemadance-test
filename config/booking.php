<?php

return [
    'otp' => [
        'ttl_minutes' => 10,
        'max_attempts' => 5,
        'test_code' => env('OTP_TEST_CODE', '0000'),
        'use_test_code' => env('OTP_USE_TEST_CODE', true),
    ],
    'sms' => [
        'provider' => env('SMS_PROVIDER', 'mock'),
        'http_url' => env('SMS_PROVIDER_URL'),
        'http_token' => env('SMS_PROVIDER_TOKEN'),
        'phone_reset_hours' => 24,
        'ip_limit' => 5,
        'ip_window_minutes' => 60,
        'phone_cooldowns' => [0, 60, 300, 1800, 3600, 14400],
    ],
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'mini_app_url' => env('TELEGRAM_MINI_APP_URL', env('APP_URL')),
    ],
    'clickhouse' => [
        'host' => env('CLICKHOUSE_HOST', 'clickhouse'),
        'port' => env('CLICKHOUSE_PORT', 8123),
        'database' => env('CLICKHOUSE_DATABASE', 'telemetry'),
        'username' => env('CLICKHOUSE_USERNAME', 'default'),
        'password' => env('CLICKHOUSE_PASSWORD', ''),
        'timeout' => 15,
    ],
    'webhook' => [
        'timeout' => 10,
        'max_attempts' => 5,
    ],
];
