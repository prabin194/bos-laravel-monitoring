<?php

namespace FaultRelay\Laravel;

use FaultRelay\Laravel\Services\PayloadSanitizer;
use FaultRelay\Laravel\Services\RelayClient;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\ServiceProvider;

class FaultRelayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/fault-relay.php', 'fault-relay');

        $this->app->singleton(PayloadSanitizer::class, function ($app) {
            return new PayloadSanitizer(
                sensitiveKeys: (array) config('fault-relay.sensitive_keys', []),
                maxTraceFrames: (int) config('fault-relay.max_trace_frames', 30),
                basePath: $app->basePath()
            );
        });

        $this->app->singleton(RelayClient::class, function () {
            return new RelayClient(
                url: (string) config('fault-relay.url', ''),
                token: (string) config('fault-relay.token', ''),
                connectTimeout: (float) config('fault-relay.connect_timeout', 1.5),
                timeout: (float) config('fault-relay.timeout', 3.0),
                maxEventBytes: (int) config('fault-relay.max_event_bytes', 65536)
            );
        });

        $this->app->singleton(FaultRelay::class, function ($app) {
            return new FaultRelay(
                $app->make(PayloadSanitizer::class),
                $app->make(RelayClient::class)
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/fault-relay.php' => config_path('fault-relay.php'),
        ], 'fault-relay-config');

        if (! config('fault-relay.enabled', false)) {
            return;
        }

        if ($this->app->bound(ExceptionHandler::class)) {
            $handler = $this->app->make(ExceptionHandler::class);
            if (method_exists($handler, 'reportable')) {
                $handler->reportable(function (\Throwable $e): void {
                    $this->app->make(FaultRelay::class)->capture($e);
                });
            }
        }
    }
}
