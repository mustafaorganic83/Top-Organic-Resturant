<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RestaurantTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TableController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyBranch(RestaurantTable::query(), $request);

        $tables = $query->orderBy('zone')->orderBy('number')->get();

        // إرفاق الطلب الحالي لكل طاولة
        $activeOrders = Order::query()
            ->whereIn('table_id', $tables->pluck('id'))
            ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->select(['id', 'table_id', 'order_number', 'status', 'total', 'guest_count', 'placed_at'])
            ->get()
            ->keyBy('table_id');

        $tables->transform(function (RestaurantTable $table) use ($activeOrders) {
            $table->setAttribute('current_order', $activeOrders->get($table->id));
            return $table;
        });

        return response()->json($tables);
    }

    public function show(RestaurantTable $table): JsonResponse
    {
        return response()->json($table->load('branch'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'number' => ['required', 'string', 'max:20'],
            'name' => ['nullable', 'string'],
            'capacity' => ['required', 'integer', 'min:1'],
            'zone' => ['nullable', 'string'],
            'shape' => ['nullable', 'string'],
            'position_x' => ['nullable', 'integer'],
            'position_y' => ['nullable', 'integer'],
        ]);

        return response()->json(RestaurantTable::create($data + ['status' => 'available', 'is_active' => true]), 201);
    }

    public function update(Request $request, RestaurantTable $table): JsonResponse
    {
        $data = $request->validate([
            'number' => ['sometimes', 'string'],
            'name' => ['sometimes', 'nullable', 'string'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'zone' => ['sometimes', 'nullable', 'string'],
            'shape' => ['sometimes', 'string'],
            'position_x' => ['sometimes', 'integer'],
            'position_y' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $table->update($data);
        return response()->json($table->fresh());
    }

    public function destroy(RestaurantTable $table): JsonResponse
    {
        $table->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    public function updateStatus(Request $request, RestaurantTable $table): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:available,reserved,occupied,cleaning'],
        ]);
        $table->update($data);
        return response()->json($table->fresh());
    }
}
