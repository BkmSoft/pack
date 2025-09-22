<?php
return [
    'enabled' => env('AUTHCLIENT_LOGGING_ENABLED', true),

    'service' => [
        'name' => env('AUTHCLIENT_SERVICE_NAME', 'UnknownService'),
        'version' => env('AUTHCLIENT_SERVICE_VERSION', '1.0.0'),
        'environment' => env('APP_ENV', 'production'),
    ],

    'rabbitmq' => [
        'enabled' => env('AUTHCLIENT_RABBITMQ_ENABLED', true),
        'host' => env('RABBITMQ_HOST', 'localhost'),
        'port' => env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'vhost' => env('RABBITMQ_VHOST', '/'),
        'exchange' => env('AUTHCLIENT_LOGS_EXCHANGE', 'logs_exchange'),
        'connection_timeout' => 3,
        'heartbeat' => 60,
    ],

    'middleware' => [
        'enabled' => env('AUTHCLIENT_HTTP_LOGGING_ENABLED', false),
        'skip_paths' => ['health', 'metrics', 'ping', 'favicon.ico'],
    ],

    'security' => [
        'mask_sensitive_fields' => true,
        'sensitive_fields' => [
            'password', 'token', 'secret', 'key', 'authorization',
            'otp', 'pin', 'ssn', 'credit_card', 'api_key',
            'access_token', 'refresh_token', 'access_jti', 'refresh_jti',
            'tokens', 'jwt', 'bearer'
        ],
        'max_data_size' => 2048,
    ],

    'fallback' => [
        'enabled' => true,
        'log_to_file' => true,
        'file_channel' => 'daily',
    ],

    'auto_observers' => env('AUTHCLIENT_AUTO_OBSERVERS', false),
    'auto_usecase_logging' => env('AUTHCLIENT_AUTO_USECASE_LOGGING', false),

    // Log Sampling
    'sampling' => [
        'enabled' => env('AUTHCLIENT_LOG_SAMPLING_ENABLED', true),
        'default_rate' => env('AUTHCLIENT_LOG_SAMPLING_RATE', 1.0),
        'levels' => [
            'DEBUG' => env('AUTHCLIENT_LOG_SAMPLING_DEBUG', 0.1),
            'INFO' => env('AUTHCLIENT_LOG_SAMPLING_INFO', 1.0),
            'WARN' => env('AUTHCLIENT_LOG_SAMPLING_WARN', 1.0),
            'ERROR' => env('AUTHCLIENT_LOG_SAMPLING_ERROR', 1.0),
            'FATAL' => env('AUTHCLIENT_LOG_SAMPLING_FATAL', 1.0),
        ],
    ],
];
