<?php

namespace BosNepal\Monitoring;

use BosNepal\Monitoring\Services\MonitoringClient;
use BosNepal\Monitoring\Services\PayloadSanitizer;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\ServiceProvider;

class BosMonitoringServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bos-monitoring.php', 'bos-monitoring');

        $this->app->singleton(PayloadSanitizer::class, function ($app) {
            return new PayloadSanitizer(
                sensitiveKeys: (array) config('bos-monitoring.sensitive_keys', []),
                maxTraceFrames: (int) config('bos-monitoring.max_trace_frames', 30),
                basePath: $app->basePath()
            );
        });

        $this->app->singleton(MonitoringClient::class, function () {
            return new MonitoringClient(
                url: (string) config('bos-monitoring.url', ''),
                token: (string) config('bos-monitoring.token', ''),
                connectTimeout: (float) config('bos-monitoring.connect_timeout', 1.5),
                timeout: (float) config('bos-monitoring.timeout', 3.0),
                maxEventBytes: (int) config('bos-monitoring.max_event_bytes', 65536)
            );
        });

        $this->app->singleton(BosMonitoring::class, function ($app) {
            return new BosMonitoring(
                $app->make(PayloadSanitizer::class),
                $app->make(MonitoringClient::class)
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/bos-monitoring.php' => config_path('bos-monitoring.php'),
        ], 'bos-monitoring-config');

        if (! config('bos-monitoring.enabled', false)) {
            return;
        }

        // Attach to Laravel's ExceptionHandler reportable hook when available.
        if ($this->app->bound(ExceptionHandler::class)) {
            $handler = $this->app->make(ExceptionHandler::class);
            if (method_exists($handler, 'reportable')) {
                $handler->reportable(function (\Throwable $e): void {
                    $this->app->make(BosMonitoring::class)->capture($e);
                });
            }
        }
    }
}
