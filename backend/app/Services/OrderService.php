<?php

namespace App\Services;

use App\Events\OrderCreated;
use App\Events\OrderUpdated;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Recipe;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function create(array $data, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($data, $userId) {
            $restaurant = Restaurant::findOrFail($data['restaurant_id']);
            $items = $data['items'] ?? [];
            abort_if(empty($items), 422, 'يجب إضافة منتج واحد على الأقل');

            // حساب المجاميع
            $subtotal = 0;
            $orderItemsData = [];
            $menuItemIds = collect($items)->pluck('menu_item_id')->unique();
            $menuItems = MenuItem::whereIn('id', $menuItemIds)
                ->where('restaurant_id', $restaurant->id)
                ->get()
                ->keyBy('id');

            foreach ($items as $line) {
                $menuItem = $menuItems->get($line['menu_item_id']);
                abort_unless($menuItem, 422, 'صنف غير موجود');
                $qty = max(1, (int) ($line['quantity'] ?? 1));
                $unitPrice = (float) ($line['unit_price'] ?? $menuItem->price);
                $modifiers = $line['modifiers'] ?? [];
                $modTotal = array_sum(array_column($modifiers, 'price'));
                $lineTotal = ($unitPrice + $modTotal) * $qty;
                $subtotal += $lineTotal;
                $orderItemsData[] = [
                    'menu_item_id' => $menuItem->id,
                    'variant_id' => $line['variant_id'] ?? null,
                    'name' => $menuItem->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'modifiers_total' => $modTotal,
                    'total' => $lineTotal,
                    'modifiers' => $modifiers,
                    'notes' => $line['notes'] ?? null,
                    'kitchen_station' => $menuItem->kitchen_station,
                    'status' => OrderItem::STATUS_PENDING,
                ];
            }

            $discount = (float) ($data['discount_amount'] ?? 0);
            $serviceCharge = (float) ($data['service_charge'] ?? 0);
            $deliveryFee = (float) ($data['delivery_fee'] ?? 0);
            $taxRate = (float) $restaurant->tax_rate;
            $taxableBase = max(0, $subtotal - $discount);
            $taxAmount = round($taxableBase * $taxRate / 100, 2);
            $total = $taxableBase + $taxAmount + $serviceCharge + $deliveryFee;

            $order = Order::create([
                'restaurant_id' => $restaurant->id,
                'branch_id' => $data['branch_id'],
                'order_number' => $this->generateOrderNumber($data['branch_id']),
                'type' => $data['type'] ?? Order::TYPE_DINE_IN,
                'status' => Order::STATUS_NEW,
                'payment_status' => Order::PAYMENT_PENDING,
                'table_id' => $data['table_id'] ?? null,
                'customer_id' => $data['customer_id'] ?? null,
                'user_id' => $userId,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discount,
                'delivery_fee' => $deliveryFee,
                'service_charge' => $serviceCharge,
                'total' => $total,
                'notes' => $data['notes'] ?? null,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'delivery_address' => $data['delivery_address'] ?? null,
                'guest_count' => $data['guest_count'] ?? 1,
                'placed_at' => now(),
            ]);

            foreach ($orderItemsData as $row) {
                $order->items()->create($row);
            }

            if ($order->table_id) {
                RestaurantTable::where('id', $order->table_id)
                    ->update(['status' => RestaurantTable::STATUS_OCCUPIED]);
            }

            $this->deductInventory($order);

            $order->load('items');
            event(new OrderCreated($order));
            return $order;
        });
    }

    public function updateStatus(Order $order, string $status, ?string $reason = null): Order
    {
        DB::transaction(function () use ($order, $status, $reason) {
            $updates = ['status' => $status];
            $now = now();
            match ($status) {
                Order::STATUS_PREPARING => $updates['preparing_at'] = $now,
                Order::STATUS_READY => $updates['ready_at'] = $now,
                Order::STATUS_COMPLETED => $updates['completed_at'] = $now,
                Order::STATUS_CANCELLED => array_merge($updates, [
                    'cancelled_at' => $updates['cancelled_at'] = $now,
                    'cancel_reason' => $updates['cancel_reason'] = $reason,
                ]),
                default => null,
            };
            $order->update($updates);

            if ($status === Order::STATUS_COMPLETED && $order->table_id) {
                RestaurantTable::where('id', $order->table_id)
                    ->update(['status' => RestaurantTable::STATUS_AVAILABLE]);
                $this->updateCustomerStats($order);
            }
            if ($status === Order::STATUS_CANCELLED) {
                $this->restoreInventory($order);
                if ($order->table_id) {
                    RestaurantTable::where('id', $order->table_id)
                        ->update(['status' => RestaurantTable::STATUS_AVAILABLE]);
                }
            }
        });
        event(new OrderUpdated($order->fresh()));
        return $order->fresh('items');
    }

    public function addPayment(Order $order, array $data, ?int $userId = null): Payment
    {
        return DB::transaction(function () use ($order, $data, $userId) {
            $payment = $order->payments()->create([
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'received_by' => $userId,
                'paid_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $paid = (float) $order->payments()->sum('amount');
            $status = $paid >= (float) $order->total ? Order::PAYMENT_PAID
                : ($paid > 0 ? Order::PAYMENT_PARTIAL : Order::PAYMENT_PENDING);
            $change = max(0, $paid - (float) $order->total);
            $order->update([
                'paid_amount' => $paid,
                'change_amount' => $change,
                'payment_status' => $status,
                'payment_method' => $data['method'],
            ]);
            event(new OrderUpdated($order->fresh()));
            return $payment;
        });
    }

    public function generateOrderNumber(int $branchId): string
    {
        $prefix = 'O' . str_pad((string) $branchId, 3, '0', STR_PAD_LEFT);
        $date = now()->format('ymd');
        $count = Order::where('branch_id', $branchId)->whereDate('created_at', now())->count() + 1;
        return $prefix . '-' . $date . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    protected function deductInventory(Order $order): void
    {
        foreach ($order->items as $item) {
            $recipes = Recipe::where('menu_item_id', $item->menu_item_id)->get();
            foreach ($recipes as $recipe) {
                $required = (float) $recipe->quantity * (int) $item->quantity;
                $inv = Inventory::where('branch_id', $order->branch_id)
                    ->where('inventory_item_id', $recipe->inventory_item_id)
                    ->first();
                if (!$inv) continue;
                $inv->decrement('quantity', $required);
                InventoryMovement::create([
                    'inventory_id' => $inv->id,
                    'type' => InventoryMovement::TYPE_SALE,
                    'quantity' => -$required,
                    'unit_cost' => (float) optional($recipe->inventoryItem)->cost_per_unit,
                    'total_cost' => $required * (float) optional($recipe->inventoryItem)->cost_per_unit,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'notes' => 'سحب تلقائي للطلب ' . $order->order_number,
                ]);
            }
        }
    }

    protected function restoreInventory(Order $order): void
    {
        foreach ($order->items as $item) {
            $recipes = Recipe::where('menu_item_id', $item->menu_item_id)->get();
            foreach ($recipes as $recipe) {
                $qty = (float) $recipe->quantity * (int) $item->quantity;
                $inv = Inventory::where('branch_id', $order->branch_id)
                    ->where('inventory_item_id', $recipe->inventory_item_id)
                    ->first();
                if (!$inv) continue;
                $inv->increment('quantity', $qty);
                InventoryMovement::create([
                    'inventory_id' => $inv->id,
                    'type' => InventoryMovement::TYPE_RETURN,
                    'quantity' => $qty,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'notes' => 'إرجاع المخزون لإلغاء الطلب ' . $order->order_number,
                ]);
            }
        }
    }

    protected function updateCustomerStats(Order $order): void
    {
        if (!$order->customer_id) return;
        $customer = Customer::find($order->customer_id);
        if (!$customer) return;
        $customer->increment('orders_count');
        $customer->increment('total_spent', (float) $order->total);
        $customer->update(['last_order_at' => now()]);
        app(LoyaltyService::class)->awardForOrder($order);
    }
}
