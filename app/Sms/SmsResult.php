<?php

namespace App\Sms;

final readonly class SmsResult
{
    public function __construct(
        public string $status,
        public ?string $providerMessageId = null,
        public ?string $errorCode = null,
    ) {}

    public static function sent(?string $providerMessageId): self
    {
        return new self('sent', $providerMessageId, null);
    }

    public static function failed(string $errorCode): self
    {
        return new self('failed', null, $errorCode);
    }

    public static function skipped(string $errorCode): self
    {
        return new self('skipped', null, $errorCode);
    }
}
