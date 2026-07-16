<?php

namespace App\Services\Payments\Providers;

use App\Models\Order;
use App\Models\PaymentIntent;
use App\Services\Payments\Contracts\PaymentCheckout;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\PaymentWebhookResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'log';
    }

    public function createCheckout(Order $order, array $config, array $context = []): PaymentCheckout
    {
        $ref = 'log-pay-'.Str::random(12);
        $url = rtrim(config('app.url'), '/').'/test-checkout/'.$ref;
        Log::channel(config('integrations.log_channel', 'stack'))->info('Payment intent', [
            'order' => $order->order_number, 'reference' => $ref, 'amount' => (float) $order->total,
        ]);
        return new PaymentCheckout(
            reference: $ref,
            status: PaymentIntent::STATUS_PENDING,
            checkoutUrl: $url,
            response: ['driver' => 'log'],
        );
    }

    public function verifyWebhook(array $payload, array $headers, array $config): PaymentWebhookResult
    {
        $ref = $payload['reference'] ?? null;
        $status = $payload['status'] ?? PaymentIntent::STATUS_PAID;
        $amount = isset($payload['amount']) ? (float) $payload['amount'] : null;
        if (!$ref) {
            return new PaymentWebhookResult(false, error: 'missing reference');
        }
        return new PaymentWebhookResult(true, $ref, $status, $amount, $payload);
    }

    public function refresh(PaymentIntent $intent, array $config): PaymentCheckout
    {
        return new PaymentCheckout(
            reference: $intent->reference,
            status: $intent->status,
            checkoutUrl: $intent->checkout_url,
            response: $intent->response,
        );
    }
}
