<?php

namespace App\Services\Payments\Contracts;

class PaymentWebhookResult
{
    public function __construct(
        public bool $verified,
        public ?string $reference = null,
        public ?string $status = null,
        public ?float $amount = null,
        public ?array $raw = null,
        public ?string $error = null,
    ) {}
}
