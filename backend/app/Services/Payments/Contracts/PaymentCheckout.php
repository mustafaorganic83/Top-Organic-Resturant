<?php

namespace App\Services\Payments\Contracts;

class PaymentCheckout
{
    public function __construct(
        public string $reference,
        public string $status,
        public ?string $checkoutUrl = null,
        public ?array $response = null,
        public ?string $error = null,
    ) {}
}
