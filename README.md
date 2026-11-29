# bosnepal/laravel-monitoring

Lightweight, non-blocking exception monitoring package for BOS Nepal Laravel applications.

## Installation

```bash
composer require bosnepal/laravel-monitoring
php artisan vendor:publish --tag=bos-monitoring-config
```

## Configuration (`.env`)

```dotenv
BOS_MONITORING_ENABLED=true
BOS_MONITORING_URL=https://monitoring.bosnepal.com/api/v1/ingest/errors
BOS_MONITORING_TOKEN=APPLICATION_SPECIFIC_TOKEN
BOS_MONITORING_APP_ID=REGISTERED_APP_UUID
BOS_MONITORING_ENV=production
BOS_MONITORING_DELIVERY=queue
```

## Laravel 11 / 12 Integration (`bootstrap/app.php`)

```php
use BosNepal\Monitoring\BosMonitoring;

->withExceptions(function (Exceptions $exceptions) {
    BosMonitoring::register($exceptions);
})
```
