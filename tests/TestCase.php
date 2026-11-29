<?php

namespace FaultRelay\Laravel\Tests;

use FaultRelay\Laravel\FaultRelayServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            FaultRelayServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('fault-relay.enabled', true);
        $app['config']->set('fault-relay.url', 'https://relay.example.test/api/v1/ingest/errors');
        $app['config']->set('fault-relay.token', 'test-ingest-token');
        $app['config']->set('fault-relay.app_id', 'app-uuid-123');
        $app['config']->set('fault-relay.env', 'testing');
    }
}
