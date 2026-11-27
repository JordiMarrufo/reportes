<?php

return [

    'bitel' => [
        'mode' => env('BITEL_CONNECTION_MODE', 'mock'),
        'base_url' => env('BITEL_BASE_URL', 'http://10.121.4.7:9000/'),
        'allowed_hosts' => ['10.121.4.7', '10.121.7.24'],
        'allowed_ports' => ['10.121.4.7' => [8000, 9000], '10.121.7.24' => [8666]],
    ],

    'msuite' => [
        'enabled' => env('MSUITE_ENABLED', false),
        'container_name' => env('MSUITE_CONTAINER_NAME', 'msuite-agent'),
        'container_ip' => env('MSUITE_CONTAINER_IP'),
        'connection_name' => env('MSUITE_CONNECTION_NAME', 'MSuite principal'),
        'bridge_url' => env('MSUITE_BRIDGE_URL'),
        'bridge_token' => env('MSUITE_BRIDGE_TOKEN'),
        'connect_timeout' => env('MSUITE_CONNECT_TIMEOUT', 10),
        'request_timeout' => env('MSUITE_REQUEST_TIMEOUT', 30),
        'max_retries' => env('MSUITE_MAX_RETRIES', 2),
        'monitor_interval' => env('MSUITE_MONITOR_INTERVAL', 5),
        'verify_ssl' => env('MSUITE_VERIFY_SSL', true),
    ],

    'initial_admin' => [
        'email' => env('INITIAL_ADMIN_EMAIL'),
        'password' => env('INITIAL_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

];
