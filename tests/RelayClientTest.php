<?php

namespace FaultRelay\Laravel\Tests;

use FaultRelay\Laravel\Services\RelayClient;
use Illuminate\Support\Facades\Http;

class RelayClientTest extends TestCase
{
    public function test_sends_payload_with_bearer_token(): void
    {
        Http::fake([
            'https://relay.example.test/*' => Http::response(['status' => 'accepted'], 201),
        ]);

        $client = new RelayClient('https://relay.example.test/api/v1/ingest/errors', 'secret-token');
        $sent = $client->send([
            'event_uuid' => '11111111-1111-1111-1111-111111111111',
            'exception_type' => 'RuntimeException',
            'message' => 'Test error',
        ]);

        $this->assertTrue($sent);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer secret-token'));
    }

    public function test_returns_false_when_url_or_token_missing(): void
    {
        $client = new RelayClient('', '');
        $this->assertFalse($client->send(['message' => 'test']));
    }
}
