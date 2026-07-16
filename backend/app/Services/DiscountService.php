<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Discount;
use App\Models\Coupon;
use App\Models\CouponUsage;
use Illuminate\Support\Facades\DB;

class DiscountService
{
    /**
     * Apply automatic discounts to order
     */
    public function applyAutomaticDiscounts(Order $order): Order
    {
        $appliedDiscounts = [];

        // Get all active automatic discounts
        $discounts = Discount::where('restaurant_id', $order->restaurant_id)
            ->where('is_active', true)
            ->where('requires_coupon_code', false)
            ->where(function ($query) {
                $query->whereNull('valid_from')
                    ->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('valid_until')
                    ->orWhere('valid_until', '>=', now());
            })
            ->get();

        foreach ($discounts as $discount) {
            if ($this->isDiscountApplicable($discount, $order)) {
                $amount = $this->calculateDiscountAmount($discount, $order);
                
                if ($amount > 0) {
                    $appliedDiscounts[] = [
                        'id' => $discount->id,
                        'name' => $discount->name,
                        'type' => $discount->type,
                        'amount' => $amount,
                    ];
                    
                    $discount->increment('times_used');
                }
            }
        }

        // Update order
        $totalDiscount = collect($appliedDiscounts)->sum('amount');
        $order->update([
            'applied_discounts' => $appliedDiscounts,
            'discount_amount' => $totalDiscount,
        ]);

        return $order;
    }

    /**
     * Apply coupon to order
     */
    public function applyCoupon(Order $order, string $couponCode): Order
    {
        return DB::transaction(function () use ($order, $couponCode) {
            $coupon = Coupon::where('code', $couponCode)
                ->where('restaurant_id', $order->restaurant_id)
                ->where('is_active', true)
                ->first();

            if (!$coupon) {
                throw new \Exception('Invalid coupon code');
            }

            // Validate coupon
            $this->validateCoupon($coupon, $order);

            // Calculate discount
            $discountAmount = $this->calculateCouponDiscount($coupon, $order);

            // Apply to order
            $appliedCoupons = $order->applied_coupons ?? [];
            $appliedCoupons[] = [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'type' => $coupon->type,
                'amount' => $discountAmount,
            ];

            $order->update([
                'applied_coupons' => $appliedCoupons,
                'coupon_discount' => ($order->coupon_discount ?? 0) + $discountAmount,
            ]);

            // Record usage
            CouponUsage::create([
                'coupon_id' => $coupon->id,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'discount_amount' => $discountAmount,
                'used_at' => now(),
            ]);

            $coupon->increment('times_used');

            return $order;
        });
    }

    /**
     * Check if discount is applicable to order
     */
    protected function isDiscountApplicable(Discount $discount, Order $order): bool
    {
        // Check minimum order amount
        if ($discount->min_order_amount && $order->subtotal < $discount->min_order_amount) {
            return false;
        }

        // Check usage limits
        if ($discount->usage_limit && $discount->times_used >= $discount->usage_limit) {
            return false;
        }

        // Check customer usage limit
        if ($discount->usage_limit_per_customer && $order->customer_id) {
            $customerUsage = Order::where('customer_id', $order->customer_id)
                ->whereJsonContains('applied_discounts', ['id' => $discount->id])
                ->count();
                
            if ($customerUsage >= $discount->usage_limit_per_customer) {
                return false;
            }
        }

        // Check day of week
        if ($discount->valid_days) {
            $currentDay = strtolower(now()->englishDayOfWeek);
            if (!in_array($currentDay, $discount->valid_days)) {
                return false;
            }
        }

        // Check time range
        if ($discount->valid_time_from && $discount->valid_time_until) {
            $currentTime = now()->format('H:i:s');
            if ($currentTime < $discount->valid_time_from || $currentTime > $discount->valid_time_until) {
                return false;
            }
        }

        // Check branches
        if ($discount->valid_branches && !in_array($order->branch_id, $discount->valid_branches)) {
            return false;
        }

        // Check order types
        if ($discount->valid_order_types && !in_array($order->type, $discount->valid_order_types)) {
            return false;
        }

        return true;
    }

    /**
     * Calculate discount amount
     */
    protected function calculateDiscountAmount(Discount $discount, Order $order): float
    {
        $amount = 0;

        switch ($discount->type) {
            case 'percentage':
                $baseAmount = $this->getApplicableAmount($discount, $order);
                $amount = $baseAmount * ($discount->value / 100);
                
                // Apply max discount limit
                if ($discount->max_discount_amount) {
                    $amount = min($amount, $discount->max_discount_amount);
                }
                break;

            case 'fixed_amount':
                $amount = $discount->value;
                break;

            case 'buy_x_get_y':
                // Implement buy X get Y logic
                $amount = $this->calculateBuyXGetY($discount, $order);
                break;
        }

        return round($amount, 2);
    }

    /**
     * Get applicable amount for discount
     */
    protected function getApplicableAmount(Discount $discount, Order $order): float
    {
        switch ($discount->applies_to) {
            case 'order':
                return $order->subtotal;

            case 'category':
                return $order->items()
                    ->whereIn('category_id', $discount->applicable_categories ?? [])
                    ->sum('total');

            case 'item':
                return $order->items()
                    ->whereIn('menu_item_id', $discount->applicable_items ?? [])
                    ->sum('total');

            default:
                return 0;
        }
    }

    /**
     * Calculate buy X get Y discount
     */
    protected function calculateBuyXGetY(Discount $discount, Order $order): float
    {
        // Simplified implementation - can be enhanced
        $itemId = $discount->applicable_items[0] ?? null;
        if (!$itemId) return 0;

        $quantity = $order->items()->where('menu_item_id', $itemId)->sum('quantity');
        $sets = floor($quantity / $discount->buy_quantity);

        if ($sets > 0) {
            $item = $order->items()->where('menu_item_id', $itemId)->first();
            return $sets * $discount->get_quantity * $item->unit_price;
        }

        return 0;
    }

    /**
     * Validate coupon
     */
    protected function validateCoupon(Coupon $coupon, Order $order): void
    {
        // Check validity period
        if ($coupon->valid_from && now()->lt($coupon->valid_from)) {
            throw new \Exception('Coupon is not yet valid');
        }

        if ($coupon->valid_until && now()->gt($coupon->valid_until)) {
            throw new \Exception('Coupon has expired');
        }

        // Check usage limits
        if ($coupon->total_uses_allowed && $coupon->times_used >= $coupon->total_uses_allowed) {
            throw new \Exception('Coupon usage limit reached');
        }

        // Check customer assignment
        if ($coupon->assigned_to_customer_id && $coupon->assigned_to_customer_id !== $order->customer_id) {
            throw new \Exception('This coupon is not valid for this customer');
        }

        // Check minimum order amount
        if ($coupon->min_order_amount && $order->subtotal < $coupon->min_order_amount) {
            throw new \Exception("Minimum order amount of {$coupon->min_order_amount} required");
        }

        // Check customer usage
        if ($order->customer_id) {
            $customerUsage = CouponUsage::where('coupon_id', $coupon->id)
                ->where('customer_id', $order->customer_id)
                ->count();
                
            if ($customerUsage >= $coupon->uses_per_customer) {
                throw new \Exception('You have already used this coupon');
            }
        }
    }

    /**
     * Calculate coupon discount
     */
    protected function calculateCouponDiscount(Coupon $coupon, Order $order): float
    {
        switch ($coupon->type) {
            case 'percentage':
                return $order->subtotal * ($coupon->value / 100);

            case 'fixed_amount':
                return $coupon->value;

            case 'free_item':
                if ($coupon->free_item_id) {
                    $item = $order->items()->where('menu_item_id', $coupon->free_item_id)->first();
                    if ($item) {
                        return $item->unit_price * $coupon->free_item_quantity;
                    }
                }
                return 0;

            default:
                return 0;
        }
    }
}
