<?php

namespace App\Services\Payments\Contracts;

use App\Models\Order;
use App\Models\PaymentIntent;

interface PaymentGateway
{
    public function name(): string;

    public function createCheckout(Order $order, array $config, array $context = []): PaymentCheckout;

    public function verifyWebhook(array $payload, array $headers, array $config): PaymentWebhookResult;

    public function refresh(PaymentIntent $intent, array $config): PaymentCheckout;
}
