<?php

namespace Tests\Unit\Sms;

use App\Services\Sms\LogSmsDriver;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class LogSmsDriverTest extends TestCase
{
    public function test_it_writes_to_log_and_returns_success(): void
    {
        $captured = null;
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('info')
            ->with($this->stringContains('[sms:log]'), $this->callback(function ($ctx) use (&$captured) {
                $captured = $ctx;

                return true;
            }));

        $driver = new LogSmsDriver($logger);
        $result = $driver->send('+254700123456', 'Hello world');

        $this->assertTrue($result->ok);
        $this->assertStringStartsWith('log-', $result->providerId);
        $this->assertSame('+254700123456', $captured['to']);
        $this->assertSame('Hello world', $captured['message']);
    }
}
