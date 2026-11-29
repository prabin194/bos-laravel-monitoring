# bosnepal/laravel-monitoring

Lightweight, non-blocking exception monitoring client for BOS Nepal Laravel applications. Reports sanitized, deduplicated exceptions to the central [BOS Monitoring](https://github.com/prabin194/bos-monitoring) platform without interrupting production requests.

---

## Requirements

- PHP `^8.2`
- Laravel `10.x`, `11.x`, or `12.x`

## Installation

```bash
composer require bosnepal/laravel-monitoring
php artisan vendor:publish --tag=bos-monitoring-config
```

## Configuration (`.env`)

Generate an application-specific ingestion token from the BOS Monitoring dashboard (`/applications`), then add to your application's `.env`:

```dotenv
BOS_MONITORING_ENABLED=true
BOS_MONITORING_URL=https://monitoring.bosnepal.com/api/v1/ingest/errors
BOS_MONITORING_TOKEN=APPLICATION_SPECIFIC_TOKEN
BOS_MONITORING_APP_ID=REGISTERED_APP_UUID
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
