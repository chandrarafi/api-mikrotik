<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MikroTik API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for connecting to MikroTik router via API
    |
    */

    'host' => env('MIKROTIK_HOST', '8.219.140.189:5823'),
    // 'host' => env('MIKROTIK_HOST', '192.168.20.1'),
    // 'port' => env('MIKROTIK_PORT', 8728),
    'username' => env('MIKROTIK_USERNAME', 'admin'),
    'password' => env('MIKROTIK_PASSWORD', 'admin'),
    'timeout' => env('MIKROTIK_TIMEOUT', 30),
];
