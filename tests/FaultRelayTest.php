<?php

namespace FaultRelay\Laravel\Tests;

use FaultRelay\Laravel\FaultRelay;
use FaultRelay\Laravel\Jobs\SendErrorReportJob;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FaultRelayTest extends TestCase
{
    public function test_dispatches_queued_job_and_deduplicates_same_exception_instance(): void
    {
        Queue::fake();

        $relay = $this->app->make(FaultRelay::class);
        $exception = new RuntimeException('Something broke');

        $relay->capture($exception);
        $relay->capture($exception);

        Queue::assertPushed(SendErrorReportJob::class, 1);
    }

    public function test_skips_ignored_exceptions(): void
    {
        Queue::fake();

        $relay = $this->app->make(FaultRelay::class);
        $validation = ValidationException::withMessages(['email' => ['Required']]);

        $relay->capture($validation);

        Queue::assertNothingPushed();
    }

    public function test_best_effort_mode_sends_http_request_and_never_throws_on_failure(): void
    {
        config()->set('fault-relay.delivery', 'best_effort');
        Http::fake([
            'https://relay.example.test/*' => Http::response(['status' => 'error'], 500),
        ]);

        $relay = $this->app->make(FaultRelay::class);
        $relay->capture(new RuntimeException('Database timeout'), 'critical', 'corr-123');

        Http::assertSentCount(1);
    }
}
