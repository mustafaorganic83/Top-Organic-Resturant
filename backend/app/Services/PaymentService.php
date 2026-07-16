<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PosSession;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Process payment for an order
     */
    public function processPayment(Order $order, array $paymentData): Payment
    {
        return DB::transaction(function () use ($order, $paymentData) {
            // Create payment record
            $payment = Payment::create([
                'tenant_id' => tenant('id'),
                'order_id' => $order->id,
                'pos_session_id' => $paymentData['pos_session_id'] ?? null,
                'payment_number' => $this->generatePaymentNumber(),
                'method' => $paymentData['method'],
                'amount' => $paymentData['amount'],
                'currency' => $paymentData['currency'] ?? 'IQD',
                'amount_received' => $paymentData['amount_received'] ?? $paymentData['amount'],
                'change_amount' => max(0, ($paymentData['amount_received'] ?? $paymentData['amount']) - $paymentData['amount']),
                'status' => 'pending',
                'card_type' => $paymentData['card_type'] ?? null,
                'card_last_four' => $paymentData['card_last_four'] ?? null,
                'transaction_id' => $paymentData['transaction_id'] ?? null,
                'reference_number' => $paymentData['reference_number'] ?? null,
                'gateway' => $paymentData['gateway'] ?? null,
                'notes' => $paymentData['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Process based on payment method
            $result = match ($payment->method) {
                'cash' => $this->processCashPayment($payment),
                'card' => $this->processCardPayment($payment, $paymentData),
                'online' => $this->processOnlinePayment($payment, $paymentData),
                'gift_card' => $this->processGiftCardPayment($payment, $paymentData),
                'loyalty_points' => $this->processLoyaltyPayment($payment, $paymentData),
                default => throw new \Exception('Invalid payment method'),
            };

            if ($result['success']) {
                $payment->update([
                    'status' => 'completed',
                    'processed_at' => now(),
                    'processed_by' => auth()->id(),
                    'authorization_code' => $result['authorization_code'] ?? null,
                    'gateway_response' => $result['response'] ?? null,
                ]);

                // Update order payment status
                $this->updateOrderPaymentStatus($order);

                // Update POS session
                if ($payment->pos_session_id) {
                    $this->updatePosSession($payment);
                }
            } else {
                $payment->update(['status' => 'failed']);
                throw new \Exception($result['message'] ?? 'Payment failed');
            }

            return $payment;
        });
    }

    /**
     * Process multiple payments for an order (split payment)
     */
    public function processMultiplePayments(Order $order, array $payments): array
    {
        return DB::transaction(function () use ($order, $payments) {
            $processedPayments = [];
            $totalPaid = 0;

            foreach ($payments as $paymentData) {
                $payment = $this->processPayment($order, $paymentData);
                $processedPayments[] = $payment;
                $totalPaid += $payment->amount;
            }

            // Verify total matches order total
            if (abs($totalPaid - $order->final_total) > 0.01) {
                throw new \Exception('Total payment amount does not match order total');
            }

            return $processedPayments;
        });
    }

    /**
     * Process cash payment
     */
    protected function processCashPayment(Payment $payment): array
    {
        // Cash is always accepted
        return ['success' => true];
    }

    /**
     * Process card payment
     */
    protected function processCardPayment(Payment $payment, array $data): array
    {
        // Integrate with payment gateway
        // This is a placeholder - implement actual gateway integration
        
        if (!empty($data['simulate_failure'])) {
            return ['success' => false, 'message' => 'Card declined'];
        }

        return [
            'success' => true,
            'authorization_code' => 'AUTH-' . strtoupper(Str::random(8)),
            'response' => ['status' => 'approved'],
        ];
    }

    /**
     * Process online payment
     */
    protected function processOnlinePayment(Payment $payment, array $data): array
    {
        // Integrate with online payment provider
        // This is a placeholder
        
        return [
            'success' => true,
            'transaction_id' => $data['transaction_id'] ?? null,
            'response' => ['status' => 'completed'],
        ];
    }

    /**
     * Process gift card payment
     */
    protected function processGiftCardPayment(Payment $payment, array $data): array
    {
        $giftCard = GiftCard::where('card_number', $data['gift_card_number'])->first();

        if (!$giftCard) {
            return ['success' => false, 'message' => 'Gift card not found'];
        }

        if ($giftCard->status !== 'active') {
            return ['success' => false, 'message' => 'Gift card is not active'];
        }

        if ($giftCard->current_balance < $payment->amount) {
            return ['success' => false, 'message' => 'Insufficient gift card balance'];
        }

        // Check expiry
        if (!$giftCard->never_expires && $giftCard->valid_until && now()->gt($giftCard->valid_until)) {
            return ['success' => false, 'message' => 'Gift card has expired'];
        }

        // Redeem from gift card
        $balanceBefore = $giftCard->current_balance;
        $giftCard->current_balance -= $payment->amount;
        $giftCard->save();

        // Log transaction
        GiftCardTransaction::create([
            'gift_card_id' => $giftCard->id,
            'order_id' => $payment->order_id,
            'type' => 'redeem',
            'amount' => -$payment->amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $giftCard->current_balance,
            'performed_by' => auth()->id(),
        ]);

        return ['success' => true, 'gift_card_id' => $giftCard->id];
    }

    /**
     * Process loyalty points payment
     */
    protected function processLoyaltyPayment(Payment $payment, array $data): array
    {
        // Implement loyalty points redemption
        // This is a placeholder
        
        return ['success' => true];
    }

    /**
     * Update order payment status
     */
    protected function updateOrderPaymentStatus(Order $order): void
    {
        $totalPaid = $order->payments()->where('status', 'completed')->sum('amount');

        if ($totalPaid >= $order->final_total) {
            $order->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
        } elseif ($totalPaid > 0) {
            $order->update(['payment_status' => 'partial']);
        }
    }

    /**
     * Update POS session totals
     */
    protected function updatePosSession(Payment $payment): void
    {
        $session = PosSession::find($payment->pos_session_id);
        
        if (!$session || !$session->is_open) {
            return;
        }

        match ($payment->method) {
            'cash' => $this->updateCashTotals($session, $payment),
            'card' => $session->increment('total_card_payments', $payment->amount),
            'online' => $session->increment('total_online_payments', $payment->amount),
            'gift_card' => $session->increment('total_gift_card_payments', $payment->amount),
            default => null,
        };

        $session->increment('total_sales', $payment->amount);
        $session->increment('total_orders');
    }

    /**
     * Update cash totals in session
     */
    protected function updateCashTotals(PosSession $session, Payment $payment): void
    {
        if ($payment->currency === 'IQD') {
            $session->increment('expected_cash_iqd', $payment->amount);
        } elseif ($payment->currency === 'USD') {
            $session->increment('expected_cash_usd', $payment->amount);
        }
    }

    /**
     * Generate payment number
     */
    protected function generatePaymentNumber(): string
    {
        $prefix = 'PAY';
        $date = now()->format('Ymd');
        $sequence = str_pad(Payment::whereDate('created_at', today())->count() + 1, 4, '0', STR_PAD_LEFT);
        
        return "{$prefix}-{$date}-{$sequence}";
    }

    /**
     * Refund payment
     */
    public function refundPayment(Payment $payment, float $amount, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $amount, $reason) {
            if ($payment->status !== 'completed') {
                throw new \Exception('Can only refund completed payments');
            }

            if ($amount > $payment->amount) {
                throw new \Exception('Refund amount cannot exceed payment amount');
            }

            // Create refund payment
            $refund = Payment::create([
                'tenant_id' => $payment->tenant_id,
                'order_id' => $payment->order_id,
                'pos_session_id' => $payment->pos_session_id,
                'payment_number' => $this->generatePaymentNumber(),
                'method' => $payment->method,
                'amount' => -$amount,
                'currency' => $payment->currency,
                'status' => 'completed',
                'reference_number' => $payment->payment_number,
                'notes' => "Refund: {$reason}",
                'processed_at' => now(),
                'processed_by' => auth()->id(),
                'created_by' => auth()->id(),
            ]);

            // Update original payment
            $payment->update(['status' => 'refunded']);

            // Update order payment status
            $this->updateOrderPaymentStatus($payment->order);

            return $refund;
        });
    }
}
