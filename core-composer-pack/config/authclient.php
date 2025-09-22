<?php


return [

    'jwt' => [
        'secret' => env('JWT_SECRET', ''),
        'issuer' => env('JWT_ISS', null),
        'audience' => env('JWT_AUD', null),
        'alg' => env('JWT_ALG', 'HS256'),
        'leeway' => (int)env('JWT_LEEWAY', 30),
        'require_typ' => 'access'
    ],


    'redis_prefix' => env('JWT_REDIS_PREFIX', 'jwt'),
    'access_ttl'   => (int) env('JWT_ACCESS_TTL', 1800),
    'refresh_ttl'  => (int) env('JWT_REFRESH_TTL', 86400),

    'request_attributes' => [
        'jwt_payload' => 'authclient.jwt_payload',
        'jwt_jti' => 'authclient.jwt_jti',
        'jwt_sub' => 'authclient.jwt_sub',
    ],
    'authorization' => [
        // PDP HTTP çağrısı yapmak istemiyorsan boş bırak (null) → sadece Redis kullanılır
        'base_url'   => env('AUTHCLIENT_AUTHZ_BASE_URL', null),
        'super_claim' => 'is_admin',
        'super_roles' => ['admin','superadmin'],
        'roles_claim' => 'roles',
        // Cache katmanları
        'redis_ttl'  => (int) env('AUTHCLIENT_AUTHZ_REDIS_TTL', 1800), // 30 dk
        'lru_ttl'    => (int) env('AUTHCLIENT_AUTHZ_LRU_TTL', 60),     // 60 sn

        // Redis key prefix (effective izin listesi ve versiyon)
        'redis_prefix' => env('AUTHCLIENT_AUTHZ_PREFIX', 'authz:'),

        // Hizmetler arası çağrı güvenliği için (opsiyonel)
    'service_jwt' => [
        'enabled' => env('AUTHCLIENT_AUTHZ_SVC_JWT_ENABLED', true),
        'iss'     => env('SERVICE_JWT_ISS', 'auth-service'),
        'aud'     => 'merchant-service',
        'secret'  => env('SERVICE_JWT_SECRET', env('JWT_SECRET')),
    ],

    'notification' => [
        'rabbitmq' => [
            'host' => env('RABBITMQ_HOST', 'localhost'),
            'port' => env('RABBITMQ_PORT', 5672),
            'user' => env('RABBITMQ_USER', 'guest'),
            'password' => env('RABBITMQ_PASSWORD', 'guest'),
            'vhost' => env('RABBITMQ_VHOST', '/'),
            'queue' => env('RABBITMQ_NOTIFICATION_QUEUE', 'notifications'),
        ],
        'email' => [
            'driver' => env('MAIL_MAILER', 'smtp'),
            'host' => env('MAIL_HOST', 'smtp.mailgun.org'),
            'port' => env('MAIL_PORT', 587),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'noreply@example.com'),
                'name' => env('MAIL_FROM_NAME', 'Auth Service'),
            ],
        ],
        'template_cache_ttl' => env('NOTIFICATION_TEMPLATE_CACHE_TTL', 3600),
        'fallback_language' => env('NOTIFICATION_FALLBACK_LANGUAGE', 'tr'),
        'default_service' => env('NOTIFICATION_DEFAULT_SERVICE', 'global'),
    ],
    ],

    'performance' => [
        'batch_size' => env('AUTHCLIENT_LOG_BATCH_SIZE', 1),
        'batch_timeout' => env('AUTHCLIENT_LOG_BATCH_TIMEOUT', 5),
        'async_processing' => env('AUTHCLIENT_LOG_ASYNC', true),
        'slow_request_warning_ms' => env('AUTHCLIENT_SLOW_WARN_MS', 750),
        'slow_request_error_ms'   => env('AUTHCLIENT_SLOW_ERROR_MS', 3000),
        'circuit_breaker' => [
            'enabled' => true,
            'failure_threshold' => 5,
            'recovery_timeout' => 30,
        ],
    ],
];
