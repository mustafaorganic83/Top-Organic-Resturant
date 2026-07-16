<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Process payment
     */
    public function processPayment(Request $request, string $orderId): JsonResponse
    {
        $request->validate([
            'method' => 'required|in:cash,card,online,gift_card,loyalty_points',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|in:IQD,USD',
            'amount_received' => 'nullable|numeric',
            'pos_session_id' => 'nullable|uuid',
            'card_type' => 'nullable|string',
            'card_last_four' => 'nullable|string|size:4',
            'transaction_id' => 'nullable|string',
            'gift_card_number' => 'nullable|string',
        ]);

        $order = Order::findOrFail($orderId);
        
        try {
            $payment = $this->paymentService->processPayment($order, $request->all());

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully',
                'data' => $payment,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Process multiple payments (split payment)
     */
    public function processMultiplePayments(Request $request, string $orderId): JsonResponse
    {
        $request->validate([
            'payments' => 'required|array|min:1',
            'payments.*.method' => 'required|in:cash,card,online,gift_card,loyalty_points',
            'payments.*.amount' => 'required|numeric|min:0',
            'payments.*.currency' => 'required|in:IQD,USD',
        ]);

        $order = Order::findOrFail($orderId);
        
        try {
            $payments = $this->paymentService->processMultiplePayments($order, $request->payments);

            return response()->json([
                'success' => true,
                'message' => 'Payments processed successfully',
                'data' => $payments,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Refund payment
     */
    public function refundPayment(Request $request, string $paymentId): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'reason' => 'required|string|max:500',
        ]);

        $payment = Payment::findOrFail($paymentId);
        
        try {
            $refund = $this->paymentService->refundPayment(
                $payment,
                $request->amount,
                $request->reason
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment refunded successfully',
                'data' => $refund,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get order payments
     */
    public function getOrderPayments(string $orderId): JsonResponse
    {
        $payments = Payment::where('order_id', $orderId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($payments);
    }

    /**
     * Get payment details
     */
    public function show(string $id): JsonResponse
    {
        $payment = Payment::with('order')->findOrFail($id);

        return response()->json($payment);
    }
}
