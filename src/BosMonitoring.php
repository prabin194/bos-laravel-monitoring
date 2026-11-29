<?php

namespace BosNepal\Monitoring;

use BosNepal\Monitoring\Jobs\SendErrorReportJob;
use BosNepal\Monitoring\Services\MonitoringClient;
use BosNepal\Monitoring\Services\PayloadSanitizer;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Support\Str;
use Throwable;

class BosMonitoring
{
    /** @var array<int, bool> */
    private array $reportedObjectIds = [];

    private bool $isDispatching = false;

    public function __construct(
        private readonly PayloadSanitizer $sanitizer,
        private readonly MonitoringClient $client
    ) {}

    /**
     * Convenience helper for Laravel 11/12 bootstrap/app.php withExceptions().
     */
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->reportable(function (Throwable $e): void {
            if (app()->bound(self::class)) {
                app(self::class)->capture($e);
            }
        });
    }

    public function capture(Throwable $e, string $severity = 'error', ?string $correlationId = null): void
    {
        if (! config('bos-monitoring.enabled', false) || $this->isDispatching) {
            return;
        }

        if ($this->shouldIgnore($e)) {
            return;
        }

        $objectId = spl_object_id($e);
        if (isset($this->reportedObjectIds[$objectId])) {
            return;
        }
        $this->reportedObjectIds[$objectId] = true;

        $this->isDispatching = true;
        try {
            $payload = $this->buildPayload($e, $severity, $correlationId);

            if (config('bos-monitoring.delivery', 'queue') === 'queue') {
                $job = new SendErrorReportJob($payload);
                $connection = config('bos-monitoring.queue_connection');
                $queue = config('bos-monitoring.queue_name', 'monitoring');

                if ($connection) {
                    $job->onConnection($connection);
                }
                if ($queue) {
                    $job->onQueue($queue);
                }

                dispatch($job);
            } else {
                $this->client->send($payload);
            }
        } catch (Throwable) {
            // Never allow monitoring failures to interrupt production requests.
        } finally {
            $this->isDispatching = false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPayload(Throwable $e, string $severity = 'error', ?string $correlationId = null): array
    {
        return [
            'event_uuid' => (string) Str::uuid(),
            'application_id' => (string) config('bos-monitoring.app_id', ''),
            'environment' => (string) config('bos-monitoring.env', 'production'),
            'exception_type' => get_class($e),
            'message' => $this->sanitizer->sanitizeMessage($e->getMessage()),
            'source_file' => $this->sanitizer->relativePath($e->getFile()),
            'line_number' => $e->getLine(),
            'stack_trace' => $this->sanitizer->sanitizeTrace($e->getTrace()),
            'timestamp' => gmdate('c'),
            'release_version' => config('bos-monitoring.release'),
            'server_identifier' => config('bos-monitoring.server_id'),
            'severity' => $severity,
            'correlation_id' => $correlationId,
        ];
    }

    private function shouldIgnore(Throwable $e): bool
    {
        foreach ((array) config('bos-monitoring.ignored_exceptions', []) as $ignoredClass) {
            if ($e instanceof $ignoredClass) {
                return true;
            }
        }

        return false;
    }
}
