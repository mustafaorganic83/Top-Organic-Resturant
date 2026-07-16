<?php

namespace App\Services\Payments;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Models\PaymentIntent;
use App\Services\Payments\Contracts\PaymentCheckout;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\PaymentWebhookResult;
use App\Services\Payments\Providers\LogPaymentGateway;
use App\Services\Payments\Providers\StripeGateway;
use App\Services\Payments\Providers\ZainCashGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function createCheckout(Order $order, array $context = []): PaymentIntent
    {
        [$name, $config] = $this->resolveConfig($order->restaurant_id, $context['provider'] ?? null);
        $gateway = $this->makeGateway($name);
        $checkout = $gateway->createCheckout($order, $config, $context);

        return PaymentIntent::create([
            'restaurant_id' => $order->restaurant_id,
            'order_id' => $order->id,
            'provider' => $name,
            'reference' => $checkout->reference ?: ('pi-'.uniqid()),
            'amount' => (float) $order->total,
            'currency' => $order->restaurant?->currency ?? 'IQD',
            'status' => $checkout->status,
            'checkout_url' => $checkout->checkoutUrl,
            'payload' => $context,
            'response' => array_filter([
                'gateway' => $checkout->response,
                'error' => $checkout->error,
            ]),
            'expires_at' => now()->addHours(2),
        ]);
    }

    public function handleWebhook(string $providerName, array $payload, array $headers): PaymentWebhookResult
    {
        $intent = PaymentIntent::query()
            ->where('provider', $providerName)
            ->where(function ($q) use ($payload) {
                $ref = $this->guessReference($payload);
                if ($ref) $q->where('reference', $ref);
            })
            ->first();
        $config = $this->configFor($intent?->restaurant_id, $providerName);
        $gateway = $this->makeGateway($providerName);
        $result = $gateway->verifyWebhook($payload, $headers, $config);

        if ($result->verified && $result->reference) {
            $found = $intent ?: PaymentIntent::where('provider', $providerName)
                ->where('reference', $result->reference)->first();
            if ($found) {
                $found->update([
                    'status' => $result->status ?? $found->status,
                    'response' => array_merge((array) $found->response, ['webhook' => $result->raw]),
                    'paid_at' => $result->status === PaymentIntent::STATUS_PAID ? now() : $found->paid_at,
                ]);
            }
        }
        return $result;
    }

    public function refresh(PaymentIntent $intent): PaymentCheckout
    {
        $config = $this->configFor($intent->restaurant_id, $intent->provider);
        return $this->makeGateway($intent->provider)->refresh($intent, $config);
    }

    protected function resolveConfig(int $restaurantId, ?string $override = null): array
    {
        if ($override) {
            return [$override, config("integrations.payment.providers.$override", [])];
        }
        $setting = IntegrationSetting::where('restaurant_id', $restaurantId)
            ->where('channel', IntegrationSetting::CHANNEL_PAYMENT)->first();
        if ($setting && $setting->is_active && $setting->provider) {
            return [$setting->provider, $setting->config ?? []];
        }
        $default = config('integrations.payment.default', 'log');
        return [$default, config("integrations.payment.providers.$default", [])];
    }

    protected function configFor(?int $restaurantId, string $providerName): array
    {
        if ($restaurantId) {
            $setting = IntegrationSetting::where('restaurant_id', $restaurantId)
                ->where('channel', IntegrationSetting::CHANNEL_PAYMENT)
                ->where('provider', $providerName)->first();
            if ($setting && is_array($setting->config)) return $setting->config;
        }
        return config("integrations.payment.providers.$providerName", []);
    }

    protected function makeGateway(string $name): PaymentGateway
    {
        return match ($name) {
            'log' => new LogPaymentGateway(),
            'zaincash' => new ZainCashGateway(),
            'stripe' => new StripeGateway(),
            default => throw new InvalidArgumentException("Unsupported payment provider: $name"),
        };
    }

    protected function guessReference(array $payload): ?string
    {
        return $payload['reference']
            ?? $payload['orderid']
            ?? $payload['orderId']
            ?? $payload['data']['object']['id']
            ?? $payload['token_orderid']
            ?? null;
    }
}
