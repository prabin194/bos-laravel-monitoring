# prabin194/fault-relay

Lightweight, non-blocking exception relay client for Laravel applications. Reports sanitized, deduplicated exceptions to a configured central ingestion endpoint without interrupting production requests.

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
        "url": "https://github.com/prabin194/fault-relay.git"
    }
]
```

Then install and publish the configuration:

```bash
composer require prabin194/fault-relay
php artisan vendor:publish --tag=fault-relay-config
```

## Configuration (`.env`)

Configure your application-specific ingestion endpoint and token in `.env`:

```dotenv
FAULT_RELAY_ENABLED=true
FAULT_RELAY_URL=https://your-monitoring-host.example/api/v1/ingest/errors
FAULT_RELAY_TOKEN=your-application-token
FAULT_RELAY_APP_ID=your-application-uuid
FAULT_RELAY_ENV=production
FAULT_RELAY_DELIVERY=queue
```

## Laravel Integration

### Laravel 11 / 12 (`bootstrap/app.php`)

```php
use FaultRelay\Laravel\FaultRelay;

->withExceptions(function (Exceptions $exceptions) {
    FaultRelay::register($exceptions);
})
```

### Explicit Reporting for Caught Exceptions

```php
use FaultRelay\Laravel\FaultRelay;

try {
    // ...
} catch (\Throwable $e) {
    app(FaultRelay::class)->capture($e, severity: 'critical', correlationId: $requestId);
}
```

## Design Guarantees

- **Non-blocking delivery**: Uses Laravel queues (`SendErrorReportJob`) with bounded retries (`3`) and exponential backoff (`5s`, `15s`, `45s`), or best-effort delivery with short connect/response timeouts (`1.5s` / `3.0s`).
- **Recursion & duplicate protection**: Tracks reported exception object IDs per request and guards against reporting its own HTTP failures.
- **Data protection**: Automatically redacts passwords, bearer tokens, database DSNs, email addresses, and configured `sensitive_keys` before transmission, and caps stack trace frames and payload size (`64 KB`).
- **Preserves existing logging**: Integrates cleanly alongside Laravel's native exception handler and log channels.
