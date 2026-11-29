<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Fault Relay
    |--------------------------------------------------------------------------
    */
    'enabled' => (bool) env('FAULT_RELAY_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Ingestion Endpoint & Credentials
    |--------------------------------------------------------------------------
    */
    'url' => env('FAULT_RELAY_URL', ''),
    'token' => env('FAULT_RELAY_TOKEN', ''),
    'app_id' => env('FAULT_RELAY_APP_ID', ''),
    'env' => env('FAULT_RELAY_ENV', env('APP_ENV', 'production')),
    'release' => env('FAULT_RELAY_RELEASE'),
    'server_id' => env('FAULT_RELAY_SERVER_ID', gethostname() ?: null),

    /*
    |--------------------------------------------------------------------------
    | Non-Blocking Delivery Settings
    |--------------------------------------------------------------------------
    */
    'delivery' => env('FAULT_RELAY_DELIVERY', 'queue'), // 'queue' or 'best_effort'
    'queue_connection' => env('FAULT_RELAY_QUEUE_CONNECTION'),
    'queue_name' => env('FAULT_RELAY_QUEUE', 'monitoring'),
    'connect_timeout' => (float) env('FAULT_RELAY_CONNECT_TIMEOUT', 1.5),
    'timeout' => (float) env('FAULT_RELAY_TIMEOUT', 3.0),
    'max_retries' => (int) env('FAULT_RELAY_MAX_RETRIES', 3),
    'max_event_bytes' => (int) env('FAULT_RELAY_MAX_EVENT_BYTES', 65536),
    'max_trace_frames' => (int) env('FAULT_RELAY_MAX_TRACE_FRAMES', 30),

    /*
    |--------------------------------------------------------------------------
    | Ignored Exceptions & Sensitive Keys
    |--------------------------------------------------------------------------
    */
    'ignored_exceptions' => [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Auth\Access\AuthorizationException::class,
        \Illuminate\Database\Eloquent\ModelNotFoundException::class,
        \Illuminate\Validation\ValidationException::class,
        \Symfony\Component\HttpKernel\Exception\HttpException::class,
    ],

    'sensitive_keys' => [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'secret',
        'authorization',
        'cookie',
        'set-cookie',
        'session',
        'citizen_id',
        'citizenship_no',
        'patient_id',
        'national_id',
        'db_password',
        'dsn',
    ],
];
