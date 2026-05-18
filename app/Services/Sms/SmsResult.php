<?php

namespace App\Services\Sms;

final readonly class SmsResult
{
    public function __construct(
        public bool $ok,
        public ?string $error = null,
        public ?string $providerId = null,
    ) {}

    public static function success(?string $providerId = null): self
    {
        return new self(true, null, $providerId);
    }

    public static function failure(string $error): self
    {
        return new self(false, $error);
    }
}
