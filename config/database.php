<?php

return [

    // Keys are unprefixed so existing data and laravel-echo-server channel names stay compatible.
    'redis' => [

        'client' => env('REDIS_CLIENT', 'predis'),

        'connection' => env('REDIS_CACHE_CONNECTION', 'default'),

        'default' => [
            'scheme' => env('SCHEME', 'tcp'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', 6379),
            'database' => env('REDIS_DB', 0),
        ],

        'unix_socket' => [
            'scheme' => 'unix',
            'path' => env('REDIS_UNIX_SOCKET', '/var/run/redis/redis.sock'),
        ],

    ],

];
