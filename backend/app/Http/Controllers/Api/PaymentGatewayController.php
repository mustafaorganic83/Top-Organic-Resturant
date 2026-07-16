<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentIntent;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentGatewayController extends Controller
{
    use TenantScoped;

    public function __construct(protected PaymentGatewayManager $gateways) {}

    public function checkout(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrder($request, $order);
        $context = $request->validate([
            'provider' => ['nullable', 'string'],
            'redirect_url' => ['nullable', 'url'],
            'success_url' => ['nullable', 'url'],
            'cancel_url' => ['nullable', 'url'],
            'lang' => ['nullable', 'in:ar,en'],
        ]);
        $intent = $this->gateways->createCheckout($order, $context);
        abort_if($intent->status === PaymentIntent::STATUS_FAILED, 422,
            $intent->response['error'] ?? 'فشل إنشاء عملية الدفع');
        return response()->json($intent, 201);
    }

    public function show(Request $request, PaymentIntent $paymentIntent): JsonResponse
    {
        abort_unless($this->canAccess($request, $paymentIntent->restaurant_id), 403);
        $latest = $this->gateways->refresh($paymentIntent);
        if ($latest->status !== $paymentIntent->status) {
            $paymentIntent->update(['status' => $latest->status]);
        }
        return response()->json($paymentIntent->fresh());
    }

    public function index(Request $request): JsonResponse
    {
        $restaurantId = $this->tenantId($request);
        abort_unless($restaurantId, 422, 'restaurant_id مطلوب');
        $query = PaymentIntent::where('restaurant_id', $restaurantId);
        if ($request->filled('status')) $query->where('status', $request->input('status'));
        if ($request->filled('provider')) $query->where('provider', $request->input('provider'));
        return response()->json($query->orderByDesc('id')->paginate($request->integer('per_page', 25)));
    }

    protected function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($this->canAccess($request, $order->restaurant_id), 403);
    }

    protected function canAccess(Request $request, int $restaurantId): bool
    {
        $user = $request->user();
        return $user && ($user->isSuperAdmin() || $user->restaurant_id === $restaurantId);
    }
}
