<?php

namespace App\Services\Sms;

use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

class LogSmsDriver implements SmsDriver
{
    public function __construct(private readonly LoggerInterface $log) {}

    public function send(string $to, string $message): SmsResult
    {
        $this->log->info('[sms:log] outbound', [
            'to' => $to,
            'message' => $message,
        ]);

        return SmsResult::success('log-'.Str::random(8));
    }
}
