<?php


return [
    'password' => [
        'version' => 'v1',
        'pepper_id' => 'k1',
        'peppers' => [
            'k1' => env('HASH_PEPPER_K1'),
            'k0' => env('HASH_PEPPER_K0'),
        ],
        'argon2id' => [
            'memory_cost' => (int)env('HASH_ARGON_MEMORY', 1 << 17), // 128MB
            'time_cost' => (int)env('HASH_ARGON_TIME', 4),
            'threads' => (int)env('HASH_ARGON_THREADS', 2),
        ],
    ],
    'hmac' => [
        'key' => env('HASH_HMAC_KEY'),
        'algo' => 'sha256',
        'encoding' => 'base64',
        'normalizer' => 'lower-trim',
    ],
    'crypto' => [
        'key' => env('HASH_CRYPTO_KEY'),
        'encoding' => 'base64',
    ],
];
