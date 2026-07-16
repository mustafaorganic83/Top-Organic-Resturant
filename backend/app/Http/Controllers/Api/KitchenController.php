<?php

namespace App\Http\Controllers\Api;

use App\Events\OrderUpdated;
use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KitchenController extends Controller
{
    use TenantScoped;

    public function orders(Request $request): JsonResponse
    {
        $query = $this->applyBranch(
            $this->applyTenant(
                Order::with(['items' => function ($q) use ($request) {
                    $q->whereIn('status', [
                        OrderItem::STATUS_PENDING,
                        OrderItem::STATUS_PREPARING,
                        OrderItem::STATUS_READY,
                    ]);
                    if ($request->filled('station')) {
                        $q->where('kitchen_station', $request->input('station'));
                    }
                }, 'table:id,number'])
                    ->whereIn('status', [Order::STATUS_NEW, Order::STATUS_PREPARING, Order::STATUS_READY]),
                $request
            ),
            $request
        );

        $orders = $query->orderBy('placed_at')->get();
        $orders = $orders->filter(fn($o) => $o->items->isNotEmpty())->values();

        return response()->json($orders);
    }

    public function startItem(Request $request, OrderItem $item): JsonResponse
    {
        $item->update([
            'status' => OrderItem::STATUS_PREPARING,
            'started_at' => now(),
        ]);
        $this->syncOrderStatus($item->order);
        return response()->json($item->fresh());
    }

    public function readyItem(Request $request, OrderItem $item): JsonResponse
    {
        $item->update([
            'status' => OrderItem::STATUS_READY,
            'completed_at' => now(),
        ]);
        $this->syncOrderStatus($item->order);
        return response()->json($item->fresh());
    }

    public function stations(Request $request): JsonResponse
    {
        $stations = $this->applyBranch(
            $this->applyTenant(
                Order::query()->join('order_items', 'orders.id', '=', 'order_items.order_id')
                    ->whereIn('order_items.status', [OrderItem::STATUS_PENDING, OrderItem::STATUS_PREPARING]),
                $request,
                'orders.restaurant_id'
            ),
            $request,
            'orders.branch_id'
        )->select(
            'order_items.kitchen_station as station',
            DB::raw('count(*) as pending_count')
        )->groupBy('order_items.kitchen_station')->get();

        return response()->json($stations);
    }

    protected function syncOrderStatus(Order $order): void
    {
        $order->refresh()->load('items');
        $statuses = $order->items->pluck('status')->unique();

        if ($statuses->every(fn($s) => $s === OrderItem::STATUS_READY)) {
            $order->update(['status' => Order::STATUS_READY, 'ready_at' => now()]);
        } elseif ($statuses->contains(OrderItem::STATUS_PREPARING) && $order->status === Order::STATUS_NEW) {
            $order->update(['status' => Order::STATUS_PREPARING, 'preparing_at' => now()]);
        }

        event(new OrderUpdated($order->fresh()));
    }
}
