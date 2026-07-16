<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuItem;
use App\Models\Customer;
use App\Models\PosSession;
use App\Models\OrderModification;
use App\Services\DiscountService;
use App\Services\TaxService;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosOrderService
{
    public function __construct(
        protected DiscountService $discountService,
        protected TaxService $taxService,
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create a new order
     */
    public function createOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $orderNumber = $this->generateOrderNumber($data['branch_id']);
            
            $order = Order::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'],
                'branch_id' => $data['branch_id'],
                'order_number' => $orderNumber,
                'display_number' => $this->getDailySequence($data['branch_id']),
                'type' => $data['type'] ?? 'dine_in',
                'status' => $data['status'] ?? 'new',
                'payment_status' => 'pending',
                'customer_id' => $data['customer_id'] ?? null,
                'table_id' => $data['table_id'] ?? null,
                'driver_id' => $data['driver_id'] ?? null,
                'pos_session_id' => $data['pos_session_id'] ?? null,
                'user_id' => $data['user_id'] ?? auth()->id(),
                'cashier_id' => $data['cashier_id'] ?? auth()->id(),
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'delivery_address' => $data['delivery_address'] ?? null,
                'guest_count' => $data['guest_count'] ?? 1,
                'currency' => $data['currency'] ?? 'IQD',
                'tracking_number' => $this->generateTrackingNumber(),
                'qr_code' => $this->generateQRCode($orderNumber),
                'is_online_order' => $data['is_online_order'] ?? false,
                'online_platform' => $data['online_platform'] ?? null,
                'placed_at' => now(),
            ]);

            if (!empty($data['items'])) {
                $this->addItemsToOrder($order, $data['items']);
            }

            $this->calculateOrderTotals($order);

            if (!empty($data['apply_auto_discounts'])) {
                $this->discountService->applyAutomaticDiscounts($order);
            }

            return $order->fresh();
        });
    }

    /**
     * Add items to order
     */
    public function addItemsToOrder(Order $order, array $items): void
    {
        foreach ($items as $item) {
            $menuItem = MenuItem::findOrFail($item['menu_item_id']);
            
            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'menu_item_id' => $menuItem->id,
                'variant_id' => $item['variant_id'] ?? null,
                'name' => $menuItem->name,
                'quantity' => $item['quantity'],
                'unit_price' => $menuItem->price,
                'modifiers' => $item['modifiers'] ?? [],
                'modifiers_total' => $this->calculateModifiersTotal($item['modifiers'] ?? []),
                'notes' => $item['notes'] ?? null,
                'kitchen_station' => $menuItem->kitchen_station,
                'status' => 'pending',
            ]);

            $orderItem->total = ($orderItem->unit_price + $orderItem->modifiers_total) * $orderItem->quantity;
            $orderItem->save();

            if ($menuItem->track_inventory) {
                $this->inventoryService->reduceStock($menuItem, $orderItem->quantity, $order->id);
            }
        }
    }

    /**
     * Calculate order totals
     */
    public function calculateOrderTotals(Order $order): Order
    {
        $order->subtotal = $order->items()->sum('total');

        if ($order->service_charge_rate) {
            $order->service_charge_amount = $order->subtotal * ($order->service_charge_rate / 100);
        }

        $taxableAmount = $order->subtotal + ($order->service_charge_taxable ? $order->service_charge_amount : 0);
        $taxResult = $this->taxService->calculateTax($taxableAmount, $order->branch_id);
        $order->tax_amount = $taxResult['tax_amount'];

        $order->total_discount = ($order->discount_amount ?? 0) + ($order->coupon_discount ?? 0) + ($order->loyalty_discount ?? 0);

        $order->total = $order->subtotal 
            + $order->service_charge_amount 
            + $order->tax_amount 
            + $order->delivery_fee 
            - $order->total_discount
            - $order->gift_card_amount;

        if ($order->currency === 'IQD') {
            $order->rounding_adjustment = round($order->total / 250) * 250 - $order->total;
        }

        $order->final_total = $order->total + $order->rounding_adjustment;
        $order->save();

        return $order;
    }

    protected function calculateModifiersTotal(array $modifiers): float
    {
        return collect($modifiers)->sum('price');
    }

    protected function generateOrderNumber(string $branchId): string
    {
        $prefix = 'ORD';
        $date = now()->format('Ymd');
        $sequence = str_pad($this->getDailySequence($branchId), 4, '0', STR_PAD_LEFT);
        return "{$prefix}-{$date}-{$sequence}";
    }

    protected function getDailySequence(string $branchId): int
    {
        return Order::where('branch_id', $branchId)
            ->whereDate('created_at', today())
            ->count() + 1;
    }

    protected function generateTrackingNumber(): string
    {
        return 'TRK-' . strtoupper(Str::random(10));
    }

    protected function generateQRCode(string $orderNumber): string
    {
        return base64_encode(json_encode([
            'order_number' => $orderNumber,
            'timestamp' => now()->timestamp,
        ]));
    }

    /**
     * Split bill - divide order into multiple bills
     */
    public function splitBill(Order $order, int $numberOfSplits, array $splitConfig = []): array
    {
        return DB::transaction(function () use ($order, $numberOfSplits, $splitConfig) {
            if ($order->is_split) {
                throw new \Exception('Order is already split');
            }

            $splitOrders = [];

            $order->update([
                'is_split' => true,
                'total_splits' => $numberOfSplits,
            ]);

            for ($i = 1; $i <= $numberOfSplits; $i++) {
                $splitOrder = $this->createSplitOrder($order, $i, $numberOfSplits, $splitConfig[$i] ?? []);
                $splitOrders[] = $splitOrder;

                OrderModification::create([
                    'order_id' => $order->id,
                    'type' => 'split',
                    'description' => "Order split into {$numberOfSplits} bills - Part {$i}",
                    'new_values' => ['split_order_id' => $splitOrder->id],
                    'performed_by' => auth()->id(),
                ]);
            }

            return $splitOrders;
        });
    }

    protected function createSplitOrder(Order $originalOrder, int $splitNumber, int $totalSplits, array $config): Order
    {
        $splitOrder = $originalOrder->replicate(['order_number', 'display_number', 'tracking_number', 'qr_code']);

        $splitOrder->parent_order_id = $originalOrder->id;
        $splitOrder->is_split = true;
        $splitOrder->split_number = $splitNumber;
        $splitOrder->total_splits = $totalSplits;
        $splitOrder->order_number = $this->generateOrderNumber($originalOrder->branch_id);
        $splitOrder->save();

        if (!empty($config['items'])) {
            foreach ($config['items'] as $itemData) {
                $originalItem = OrderItem::find($itemData['order_item_id']);
                if ($originalItem) {
                    $splitItem = $originalItem->replicate();
                    $splitItem->order_id = $splitOrder->id;
                    $splitItem->quantity = $itemData['quantity'];
                    $splitItem->total = ($splitItem->unit_price + $splitItem->modifiers_total) * $splitItem->quantity;
                    $splitItem->save();
                }
            }
        } else {
            foreach ($originalOrder->items as $item) {
                $splitItem = $item->replicate();
                $splitItem->order_id = $splitOrder->id;
                $splitItem->quantity = $item->quantity / $totalSplits;
                $splitItem->total = ($splitItem->unit_price + $splitItem->modifiers_total) * $splitItem->quantity;
                $splitItem->save();
            }
        }

        $this->calculateOrderTotals($splitOrder);
        return $splitOrder;
    }

    public function mergeBills(array $orderIds, array $options = []): Order
    {
        return DB::transaction(function () use ($orderIds, $options) {
            $orders = Order::whereIn('id', $orderIds)->get();

            if ($orders->count() < 2) {
                throw new \Exception('At least 2 orders required for merge');
            }

            $branchId = $orders->first()->branch_id;
            foreach ($orders as $order) {
                if ($order->branch_id !== $branchId) {
                    throw new \Exception('Cannot merge orders from different branches');
                }
                if ($order->payment_status === 'paid') {
                    throw new \Exception('Cannot merge paid orders');
                }
            }

            $mergedOrder = $orders->first()->replicate(['order_number', 'display_number', 'tracking_number']);
            $mergedOrder->is_merged = true;
            $mergedOrder->merged_from_orders = $orderIds;
            $mergedOrder->order_number = $this->generateOrderNumber($branchId);
            $mergedOrder->table_id = $options['new_table_id'] ?? $orders->first()->table_id;
            $mergedOrder->save();

            foreach ($orders as $order) {
                foreach ($order->items as $item) {
                    $mergedItem = $item->replicate();
                    $mergedItem->order_id = $mergedOrder->id;
                    $mergedItem->save();
                }

                $order->update(['status' => 'cancelled']);

                OrderModification::create([
                    'order_id' => $order->id,
                    'type' => 'merge',
                    'description' => "Order merged into {$mergedOrder->order_number}",
                    'new_values' => ['merged_order_id' => $mergedOrder->id],
                    'performed_by' => auth()->id(),
                ]);
            }

            $this->calculateOrderTotals($mergedOrder);
            return $mergedOrder;
        });
    }

    public function transferTable(Order $order, string $newTableId, string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $newTableId, $reason) {
            $oldTableId = $order->table_id;

            $order->update([
                'transferred_from_table_id' => $oldTableId,
                'transferred_to_table_id' => $newTableId,
                'table_id' => $newTableId,
                'transferred_at' => now(),
                'transferred_by' => auth()->id(),
            ]);

            OrderModification::create([
                'order_id' => $order->id,
                'type' => 'transfer_table',
                'description' => 'Order transferred to new table',
                'old_values' => ['table_id' => $oldTableId],
                'new_values' => ['table_id' => $newTableId],
                'reason' => $reason,
                'performed_by' => auth()->id(),
            ]);

            return $order;
        });
    }

    public function transferItems(Order $fromOrder, Order $toOrder, array $itemsToTransfer): array
    {
        return DB::transaction(function () use ($fromOrder, $toOrder, $itemsToTransfer) {
            foreach ($itemsToTransfer as $transferData) {
                $item = OrderItem::find($transferData['order_item_id']);

                if (!$item || $item->order_id !== $fromOrder->id) {
                    continue;
                }

                $quantityToTransfer = $transferData['quantity'];

                if ($quantityToTransfer >= $item->quantity) {
                    $item->update(['order_id' => $toOrder->id]);
                } else {
                    $item->quantity -= $quantityToTransfer;
                    $item->total = ($item->unit_price + $item->modifiers_total) * $item->quantity;
                    $item->save();

                    $newItem = $item->replicate();
                    $newItem->order_id = $toOrder->id;
                    $newItem->quantity = $quantityToTransfer;
                    $newItem->total = ($newItem->unit_price + $newItem->modifiers_total) * $newItem->quantity;
                    $newItem->save();
                }
            }

            $this->calculateOrderTotals($fromOrder);
            $this->calculateOrderTotals($toOrder);

            OrderModification::create([
                'order_id' => $fromOrder->id,
                'type' => 'transfer_order',
                'description' => "Items transferred to order {$toOrder->order_number}",
                'performed_by' => auth()->id(),
            ]);

            return [$fromOrder->fresh(), $toOrder->fresh()];
        });
    }

    public function voidItem(OrderItem $item, string $reason): OrderItem
    {
        return DB::transaction(function () use ($item, $reason) {
            $item->update(['status' => 'void']);

            OrderModification::create([
                'order_id' => $item->order_id,
                'type' => 'item_void',
                'description' => "Item voided: {$item->name}",
                'reason' => $reason,
                'performed_by' => auth()->id(),
            ]);

            $this->calculateOrderTotals($item->order);
            return $item;
        });
    }

    public function updateStatus(Order $order, string $status): Order
    {
        $order->update(['status' => $status]);

        match ($status) {
            'confirmed' => $order->update(['confirmed_at' => now()]),
            'preparing' => $order->update(['preparing_at' => now()]),
            'ready' => $order->update(['ready_at' => now()]),
            'completed' => $order->update(['completed_at' => now()]),
            'cancelled' => $order->update(['cancelled_at' => now()]),
            default => null,
        };

        return $order;
    }
}
