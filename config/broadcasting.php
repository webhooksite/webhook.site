<?php

return [

    'default' => env('BROADCAST_DRIVER', 'redis'),

    // "path": browsers connect via the web server's /socket.io proxy, "port": directly to :6001
    'echo_host_mode' => env('ECHO_HOST_MODE', 'path'),

    'connections' => [

        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_KEY'),
            'secret' => env('PUSHER_SECRET'),
            'app_id' => env('PUSHER_APP_ID'),
            'options' => [
                'cluster' => env('PUSHER_CLUSTER', 'eu'),
                'useTLS' => true,
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_BROADCAST_CONNECTION', 'default'),
        ],

    ],

];
