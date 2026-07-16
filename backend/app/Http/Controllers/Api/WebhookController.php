<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentIntent;
use App\Services\OrderService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(
        protected PaymentGatewayManager $gateways,
        protected OrderService $orderService,
    ) {}

    public function payment(Request $request, string $provider): JsonResponse
    {
        $payload = $request->all();
        $result = $this->gateways->handleWebhook($provider, $payload, $request->headers->all());

        if (!$result->verified) {
            Log::warning("payment webhook[$provider] failed verification", ['error' => $result->error]);
            return response()->json(['ok' => false, 'error' => $result->error], 400);
        }

        if ($result->status === PaymentIntent::STATUS_PAID && $result->reference) {
            $intent = PaymentIntent::where('provider', $provider)
                ->where('reference', $result->reference)->first();
            if ($intent && $intent->order) {
                $this->orderService->addPayment($intent->order, [
                    'amount' => $result->amount ?? (float) $intent->amount,
                    'method' => 'wallet',
                    'reference' => $intent->reference,
                    'notes' => "Online via {$provider}",
                ]);
            }
        }
        return response()->json(['ok' => true, 'status' => $result->status]);
    }

    public function whatsappVerify(Request $request): mixed
    {
        $expected = config('integrations.whatsapp.providers.whatsapp_cloud.verify_token');
        if ($request->query('hub_mode') === 'subscribe'
            && $expected
            && $request->query('hub_verify_token') === $expected) {
            return response($request->query('hub_challenge'), 200);
        }
        return response('forbidden', 403);
    }

    public function whatsappInbound(Request $request): JsonResponse
    {
        Log::channel(config('integrations.log_channel', 'stack'))
            ->info('whatsapp.inbound', $request->all());
        return response()->json(['ok' => true]);
    }
}
