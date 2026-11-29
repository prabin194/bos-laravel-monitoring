<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable BOS Monitoring
    |--------------------------------------------------------------------------
    */
    'enabled' => (bool) env('BOS_MONITORING_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Central Ingestion Endpoint & Credentials
    |--------------------------------------------------------------------------
    */
    'url' => env('BOS_MONITORING_URL', 'https://monitoring.bosnepal.com/api/v1/ingest/errors'),
    'token' => env('BOS_MONITORING_TOKEN', ''),
    'app_id' => env('BOS_MONITORING_APP_ID', ''),
    'env' => env('BOS_MONITORING_ENV', env('APP_ENV', 'production')),
    'release' => env('BOS_MONITORING_RELEASE'),
    'server_id' => env('BOS_MONITORING_SERVER_ID', gethostname() ?: null),

    /*
    |--------------------------------------------------------------------------
    | Non-Blocking Delivery Settings
    |--------------------------------------------------------------------------
    */
    'delivery' => env('BOS_MONITORING_DELIVERY', 'queue'), // 'queue' or 'best_effort'
    'queue_connection' => env('BOS_MONITORING_QUEUE_CONNECTION'),
    'queue_name' => env('BOS_MONITORING_QUEUE', 'monitoring'),
    'connect_timeout' => (float) env('BOS_MONITORING_CONNECT_TIMEOUT', 1.5),
    'timeout' => (float) env('BOS_MONITORING_TIMEOUT', 3.0),
    'max_retries' => (int) env('BOS_MONITORING_MAX_RETRIES', 3),
    'max_event_bytes' => (int) env('BOS_MONITORING_MAX_EVENT_BYTES', 65536),
    'max_trace_frames' => (int) env('BOS_MONITORING_MAX_TRACE_FRAMES', 30),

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
