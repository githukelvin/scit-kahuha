<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | Supported: "log", "africastalking"
    |
    | - log:           writes outbound payload to laravel.log (dev default)
    | - africastalking: uses the AT SDK; requires SMS_AT_* env vars
    */

    'driver' => env('SMS_DRIVER', 'log'),

    'from' => env('SMS_FROM', 'SCIT'),

    'africastalking' => [
        'username' => env('SMS_AT_USERNAME', 'sandbox'),
        'api_key' => env('SMS_AT_API_KEY'),
    ],
];
