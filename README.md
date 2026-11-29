# bosnepal/laravel-monitoring

Lightweight, non-blocking exception monitoring client for Laravel applications. Reports sanitized, deduplicated exceptions to a configured central monitoring ingestion endpoint without interrupting production requests.

---

## Requirements

- PHP `^8.2`
- Laravel `10.x`, `11.x`, or `12.x`

## Installation

Add the repository to your application's `composer.json`:

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/prabin194/bos-laravel-monitoring.git"
    }
]
```

Then install and publish the configuration:

```bash
composer require bosnepal/laravel-monitoring
php artisan vendor:publish --tag=bos-monitoring-config
```

## Configuration (`.env`)

Configure your application-specific ingestion endpoint and token in `.env`:

```dotenv
BOS_MONITORING_ENABLED=true
BOS_MONITORING_URL=https://your-monitoring-host.example/api/v1/ingest/errors
BOS_MONITORING_TOKEN=your-application-token
BOS_MONITORING_APP_ID=your-application-uuid
BOS_MONITORING_ENV=production
BOS_MONITORING_DELIVERY=queue
```

## Laravel Integration

### Laravel 11 / 12 (`bootstrap/app.php`)

```php
use BosNepal\Monitoring\BosMonitoring;

->withExceptions(function (Exceptions $exceptions) {
    BosMonitoring::register($exceptions);
})
```

### Explicit Reporting for Caught Exceptions

```php
use BosNepal\Monitoring\BosMonitoring;

try {
    // ...
} catch (\Throwable $e) {
    app(BosMonitoring::class)->capture($e, severity: 'critical', correlationId: $requestId);
}
```

## Design Guarantees

- **Non-blocking delivery**: Uses Laravel queues (`SendErrorReportJob`) with bounded retries (`3`) and exponential backoff (`5s`, `15s`, `45s`), or best-effort delivery with short connect/response timeouts (`1.5s` / `3.0s`).
- **Recursion & duplicate protection**: Tracks reported exception object IDs per request and guards against reporting its own HTTP failures.
- **Data protection**: Automatically redacts passwords, bearer tokens, database DSNs, email addresses, and configured `sensitive_keys` before transmission, and caps stack trace frames and payload size (`64 KB`).
- **Preserves existing logging**: Integrates cleanly alongside Laravel's native exception handler and log channels.
