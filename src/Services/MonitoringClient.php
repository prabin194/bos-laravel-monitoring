<?php

namespace BosNepal\Monitoring\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class MonitoringClient
{
    public function __construct(
        private readonly string $url,
        private readonly string $token,
        private readonly float $connectTimeout = 1.5,
        private readonly float $timeout = 3.0,
        private readonly int $maxEventBytes = 65536
    ) {}

    /**
     * Send a sanitized error event with bounded timeout and payload size.
     *
     * @param  array<string, mixed>  $payload
     */
    public function send(array $payload): bool
    {
        if ($this->url === '' || $this->token === '') {
            return false;
        }

        $encoded = json_encode($payload);
        if ($encoded === false || strlen($encoded) > $this->maxEventBytes) {
            $payload['stack_trace'] = array_slice($payload['stack_trace'] ?? [], 0, 5);
            $encoded = json_encode($payload);
            if ($encoded === false || strlen($encoded) > $this->maxEventBytes) {
                return false;
            }
        }

        try {
            $response = Http::connectTimeout($this->connectTimeout)
                ->timeout($this->timeout)
                ->acceptJson()
                ->withToken($this->token)
                ->post($this->url, $payload);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
