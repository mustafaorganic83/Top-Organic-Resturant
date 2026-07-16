<?php

namespace App\Services\Notifications\Contracts;

class MessageResult
{
    public function __construct(
        public bool $success,
        public ?string $reference = null,
        public ?array $response = null,
        public ?string $error = null,
    ) {}

    public static function ok(?string $reference = null, ?array $response = null): self
    {
        return new self(true, $reference, $response);
    }

    public static function failed(string $error, ?array $response = null): self
    {
        return new self(false, null, $response, $error);
    }
}
