<?php

namespace FaultRelay\Laravel\Tests;

use FaultRelay\Laravel\Services\PayloadSanitizer;

class PayloadSanitizerTest extends TestCase
{
    public function test_redacts_passwords_tokens_dsns_and_emails(): void
    {
        $sanitizer = new PayloadSanitizer(['citizen_id', 'db_password'], 10, '/var/www/app');

        $raw = 'Connection failed mysql://admin:s3cr3t@10.0.0.5/db password=mysecret Bearer abc.def.ghi citizen_id=998877 user@example.com';
        $clean = $sanitizer->sanitizeMessage($raw);

        $this->assertStringNotContainsString('s3cr3t', $clean);
        $this->assertStringNotContainsString('mysecret', $clean);
        $this->assertStringNotContainsString('abc.def.ghi', $clean);
        $this->assertStringNotContainsString('998877', $clean);
        $this->assertStringNotContainsString('user@example.com', $clean);
    }

    public function test_strips_base_path_and_limits_trace_frames(): void
    {
        $sanitizer = new PayloadSanitizer([], 2, '/var/www/app');

        $trace = [
            ['file' => '/var/www/app/app/Http/Controllers/TestController.php', 'line' => 15, 'function' => 'index'],
            ['file' => '/var/www/app/routes/web.php', 'line' => 20, 'function' => 'handle'],
            ['file' => '/var/www/app/public/index.php', 'line' => 50, 'function' => 'main'],
        ];

        $sanitized = $sanitizer->sanitizeTrace($trace);

        $this->assertCount(2, $sanitized);
        $this->assertSame('app/Http/Controllers/TestController.php', $sanitized[0]['file']);
    }
}
