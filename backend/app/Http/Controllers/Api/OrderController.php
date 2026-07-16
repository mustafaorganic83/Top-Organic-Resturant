<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use TenantScoped;

    public function __construct(protected OrderService $service) {}

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyBranch(
            $this->applyTenant(
                Order::with(['table:id,number', 'customer:id,name,phone', 'cashier:id,name', 'items']),
                $request
            ),
            $request
        );

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }
        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('order_number', 'ilike', "%$search%")->orWhere('customer_phone', 'ilike', "%$search%")->orWhere('customer_name', 'ilike', "%$search%"));
        }

        return response()->json($query->orderByDesc('id')->paginate($request->integer('per_page', 25)));
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json($order->load(['items.menuItem:id,name,image', 'payments', 'table', 'customer', 'driver', 'cashier:id,name', 'branch:id,name']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'type' => ['required', 'in:dine_in,takeaway,delivery'],
            'table_id' => ['nullable', 'exists:restaurant_tables,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'delivery_address' => ['nullable', 'string'],
            'guest_count' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'service_charge' => ['nullable', 'numeric', 'min:0'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.variant_id' => ['nullable', 'exists:menu_item_variants,id'],
            'items.*.modifiers' => ['nullable', 'array'],
            'items.*.notes' => ['nullable', 'string'],
        ]);
        $data['restaurant_id'] = $this->tenantId($request);
        abort_unless($data['restaurant_id'], 422, 'restaurant_id مطلوب');

        $order = $this->service->create($data, $request->user()?->id);
        return response()->json($order->load(['items', 'table:id,number']), 201);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'notes' => ['sometimes', 'nullable', 'string'],
            'customer_name' => ['sometimes', 'nullable', 'string'],
            'customer_phone' => ['sometimes', 'nullable', 'string'],
            'delivery_address' => ['sometimes', 'nullable', 'string'],
            'driver_id' => ['sometimes', 'nullable', 'exists:drivers,id'],
        ]);
        $order->update($data);
        return response()->json($order->fresh('items'));
    }

    public function destroy(Order $order): JsonResponse
    {
        abort_if(in_array($order->status, [Order::STATUS_COMPLETED]), 422, 'لا يمكن حذف طلب مكتمل');
        $order->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,preparing,ready,out_for_delivery,completed,cancelled'],
            'reason' => ['nullable', 'string'],
        ]);
        $order = $this->service->updateStatus($order, $data['status'], $data['reason'] ?? null);
        return response()->json($order);
    }

    public function addPayment(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,card,wallet,bank_transfer'],
            'reference' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
        $payment = $this->service->addPayment($order, $data, $request->user()?->id);
        return response()->json(['payment' => $payment, 'order' => $order->fresh()], 201);
    }

    public function addItems(Request $request, Order $order): JsonResponse
    {
        abort_if(in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED]), 422, 'لا يمكن التعديل');
        // إعادة الإنشاء بسيطة: نضيف عناصر ونعيد حساب المجموع
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        foreach ($data['items'] as $line) {
            $menu = \App\Models\MenuItem::findOrFail($line['menu_item_id']);
            $qty = (int) $line['quantity'];
            $order->items()->create([
                'menu_item_id' => $menu->id,
                'name' => $menu->name,
                'quantity' => $qty,
                'unit_price' => $menu->price,
                'total' => $menu->price * $qty,
                'notes' => $line['notes'] ?? null,
                'kitchen_station' => $menu->kitchen_station,
                'status' => \App\Models\OrderItem::STATUS_PENDING,
            ]);
        }
        $order->update(['subtotal' => $order->items()->sum('total')]);
        return response()->json($order->fresh('items'));
    }

    public function removeItem(Order $order, int $item): JsonResponse
    {
        abort_if(in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED]), 422, 'لا يمكن التعديل');
        $order->items()->whereKey($item)->delete();
        $order->update(['subtotal' => $order->items()->sum('total')]);
        return response()->json($order->fresh('items'));
    }
}
