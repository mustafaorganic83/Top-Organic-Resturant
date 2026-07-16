<?php

namespace App\Services\Payments\Providers;

use App\Models\Order;
use App\Models\PaymentIntent;
use App\Services\Payments\Contracts\PaymentCheckout;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\PaymentWebhookResult;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class ZainCashGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'zaincash';
    }

    public function createCheckout(Order $order, array $config, array $context = []): PaymentCheckout
    {
        $merchantId = $config['merchant_id'] ?? null;
        $msisdn = $config['msisdn'] ?? null;
        $secret = $config['secret'] ?? null;
        $base = $this->baseUrl($config);
        if (!$merchantId || !$msisdn || !$secret) {
            return new PaymentCheckout('', PaymentIntent::STATUS_FAILED, error: 'ZainCash credentials missing');
        }
        $orderId = $order->order_number.'-'.Str::random(6);
        $payload = [
            'amount' => (int) round((float) $order->total),
            'serviceType' => $context['service_type'] ?? 'Restaurant Order',
            'msisdn' => $msisdn,
            'orderId' => $orderId,
            'redirectUrl' => $context['redirect_url'] ?? rtrim(config('app.url'), '/').'/payments/return',
            'iat' => time(),
            'exp' => time() + 60 * 60 * 4,
        ];
        try {
            $token = JWT::encode($payload, $secret, 'HS256');
            $resp = Http::asForm()->timeout(20)->post("{$base}/transaction/init", [
                'token' => $token, 'merchantId' => $merchantId, 'lang' => $context['lang'] ?? 'ar',
            ]);
            $data = $resp->json() ?? [];
            if (!$resp->successful() || empty($data['id'])) {
                return new PaymentCheckout($orderId, PaymentIntent::STATUS_FAILED,
                    response: $data, error: $data['err']['msg'] ?? 'ZainCash init failed');
            }
            $url = "{$base}/transaction/pay?id=".$data['id'];
            return new PaymentCheckout($orderId, PaymentIntent::STATUS_PENDING, $url, $data);
        } catch (Throwable $e) {
            return new PaymentCheckout($orderId, PaymentIntent::STATUS_FAILED, error: $e->getMessage());
        }
    }

    public function verifyWebhook(array $payload, array $headers, array $config): PaymentWebhookResult
    {
        $secret = $config['secret'] ?? null;
        $token = $payload['token'] ?? null;
        if (!$secret || !$token) {
            return new PaymentWebhookResult(false, error: 'missing token/secret');
        }
        try {
            $decoded = (array) JWT::decode($token, new Key($secret, 'HS256'));
            $status = match (strtolower($decoded['status'] ?? '')) {
                'success' => PaymentIntent::STATUS_PAID,
                'pending' => PaymentIntent::STATUS_PROCESSING,
                'failed' => PaymentIntent::STATUS_FAILED,
                default => PaymentIntent::STATUS_PROCESSING,
            };
            return new PaymentWebhookResult(true,
                reference: $decoded['orderid'] ?? $decoded['orderId'] ?? null,
                status: $status,
                amount: isset($decoded['amount']) ? (float) $decoded['amount'] : null,
                raw: $decoded,
            );
        } catch (Throwable $e) {
            return new PaymentWebhookResult(false, error: $e->getMessage());
        }
    }

    public function refresh(PaymentIntent $intent, array $config): PaymentCheckout
    {
        return new PaymentCheckout($intent->reference, $intent->status, $intent->checkout_url, $intent->response);
    }

    protected function baseUrl(array $config): string
    {
        $env = $config['environment'] ?? 'test';
        return $env === 'production'
            ? 'https://api.zaincash.iq'
            : 'https://test.zaincash.iq';
    }
}
