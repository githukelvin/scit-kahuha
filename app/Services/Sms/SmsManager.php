<?php

namespace App\Services\Sms;

/**
 * Thin wrapper that lets callers depend on a single concrete class
 * regardless of which underlying driver is active.
 */
class SmsManager implements SmsDriver
{
    public function __construct(private readonly SmsDriver $driver) {}

    public function send(string $to, string $message): SmsResult
    {
        return $this->driver->send($to, $message);
    }

    public function driver(): SmsDriver
    {
        return $this->driver;
    }
}
