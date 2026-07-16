<?php

namespace App\Services\Payments\Providers;

use App\Models\Order;
use App\Models\PaymentIntent;
use App\Services\Payments\Contracts\PaymentCheckout;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\PaymentWebhookResult;
use Illuminate\Support\Facades\Http;
use Throwable;

class StripeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'stripe';
    }

    public function createCheckout(Order $order, array $config, array $context = []): PaymentCheckout
    {
        $secret = $config['secret_key'] ?? null;
        $currency = strtolower($config['currency'] ?? $order->restaurant?->currency ?? 'usd');
        $successUrl = $context['success_url'] ?? rtrim(config('app.url'), '/').'/payments/success';
        $cancelUrl = $context['cancel_url'] ?? rtrim(config('app.url'), '/').'/payments/cancel';
        if (!$secret) {
            return new PaymentCheckout('', PaymentIntent::STATUS_FAILED, error: 'Stripe secret_key missing');
        }
        try {
            $resp = Http::asForm()->withBasicAuth($secret, '')->timeout(20)
                ->post('https://api.stripe.com/v1/checkout/sessions', [
                    'mode' => 'payment',
                    'success_url' => $successUrl.'?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => $cancelUrl,
                    'client_reference_id' => (string) $order->id,
                    'line_items[0][quantity]' => 1,
                    'line_items[0][price_data][currency]' => $currency,
                    'line_items[0][price_data][unit_amount]' => (int) round((float) $order->total * 100),
                    'line_items[0][price_data][product_data][name]' => 'Order '.$order->order_number,
                    'metadata[order_id]' => (string) $order->id,
                ]);
            $data = $resp->json() ?? [];
            if (!$resp->successful() || empty($data['id'])) {
                return new PaymentCheckout('', PaymentIntent::STATUS_FAILED,
                    response: $data, error: $data['error']['message'] ?? 'Stripe init failed');
            }
            return new PaymentCheckout($data['id'], PaymentIntent::STATUS_PENDING,
                $data['url'] ?? null, $data);
        } catch (Throwable $e) {
            return new PaymentCheckout('', PaymentIntent::STATUS_FAILED, error: $e->getMessage());
        }
    }

    public function verifyWebhook(array $payload, array $headers, array $config): PaymentWebhookResult
    {
        $type = $payload['type'] ?? null;
        $object = $payload['data']['object'] ?? [];
        $ref = $object['id'] ?? null;
        if (!$type || !$ref) {
            return new PaymentWebhookResult(false, error: 'missing event type/id');
        }
        $status = match ($type) {
            'checkout.session.completed' => PaymentIntent::STATUS_PAID,
            'checkout.session.expired' => PaymentIntent::STATUS_EXPIRED,
            'payment_intent.payment_failed' => PaymentIntent::STATUS_FAILED,
            default => PaymentIntent::STATUS_PROCESSING,
        };
        $amount = isset($object['amount_total']) ? ((int) $object['amount_total']) / 100 : null;
        return new PaymentWebhookResult(true, $ref, $status, $amount, $payload);
    }

    public function refresh(PaymentIntent $intent, array $config): PaymentCheckout
    {
        $secret = $config['secret_key'] ?? null;
        if (!$secret) {
            return new PaymentCheckout($intent->reference, $intent->status, $intent->checkout_url);
        }
        try {
            $resp = Http::withBasicAuth($secret, '')->timeout(15)
                ->get("https://api.stripe.com/v1/checkout/sessions/{$intent->reference}");
            $data = $resp->json() ?? [];
            $status = match ($data['payment_status'] ?? null) {
                'paid' => PaymentIntent::STATUS_PAID,
                'unpaid' => PaymentIntent::STATUS_PENDING,
                default => $intent->status,
            };
            return new PaymentCheckout($intent->reference, $status, $data['url'] ?? $intent->checkout_url, $data);
        } catch (Throwable $e) {
            return new PaymentCheckout($intent->reference, $intent->status, $intent->checkout_url, error: $e->getMessage());
        }
    }
}
