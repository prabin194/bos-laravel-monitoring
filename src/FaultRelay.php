<?php

namespace FaultRelay\Laravel;

use FaultRelay\Laravel\Jobs\SendErrorReportJob;
use FaultRelay\Laravel\Services\PayloadSanitizer;
use FaultRelay\Laravel\Services\RelayClient;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Support\Str;
use Throwable;

class FaultRelay
{
    /** @var array<int, bool> */
    private array $reportedObjectIds = [];

    private bool $isDispatching = false;

    public function __construct(
        private readonly PayloadSanitizer $sanitizer,
        private readonly RelayClient $client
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
        if (! config('fault-relay.enabled', false) || $this->isDispatching) {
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

            if (config('fault-relay.delivery', 'queue') === 'queue') {
                $job = new SendErrorReportJob($payload);
                $connection = config('fault-relay.queue_connection');
                $queue = config('fault-relay.queue_name', 'monitoring');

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
            // Never allow relay failures to interrupt production requests.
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
            'application_id' => (string) config('fault-relay.app_id', ''),
            'environment' => (string) config('fault-relay.env', 'production'),
            'exception_type' => get_class($e),
            'message' => $this->sanitizer->sanitizeMessage($e->getMessage()),
            'source_file' => $this->sanitizer->relativePath($e->getFile()),
            'line_number' => $e->getLine(),
            'stack_trace' => $this->sanitizer->sanitizeTrace($e->getTrace()),
            'timestamp' => gmdate('c'),
            'release_version' => config('fault-relay.release'),
            'server_identifier' => config('fault-relay.server_id'),
            'severity' => $severity,
            'correlation_id' => $correlationId,
        ];
    }

    private function shouldIgnore(Throwable $e): bool
    {
        foreach ((array) config('fault-relay.ignored_exceptions', []) as $ignoredClass) {
            if ($e instanceof $ignoredClass) {
                return true;
            }
        }

        return false;
    }
}
