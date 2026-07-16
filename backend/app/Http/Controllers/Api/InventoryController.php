<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    use TenantScoped;

    public function items(Request $request): JsonResponse
    {
        $query = $this->applyTenant(InventoryItem::query(), $request);
        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'ilike', "%$search%")->orWhere('sku', 'ilike', "%$search%"));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }
        return response()->json($query->orderBy('name')->paginate($request->integer('per_page', 50)));
    }

    public function storeItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string'],
            'name_en' => ['nullable', 'string'],
            'sku' => ['nullable', 'string'],
            'barcode' => ['nullable', 'string'],
            'category' => ['required', 'string'],
            'unit' => ['required', 'string'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'reorder_quantity' => ['nullable', 'numeric', 'min:0'],
        ]);
        $data['restaurant_id'] = $this->tenantId($request);
        return response()->json(InventoryItem::create($data + ['is_active' => true]), 201);
    }

    public function updateItem(Request $request, InventoryItem $item): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string'],
            'sku' => ['sometimes', 'nullable', 'string'],
            'barcode' => ['sometimes', 'nullable', 'string'],
            'category' => ['sometimes', 'string'],
            'unit' => ['sometimes', 'string'],
            'cost_per_unit' => ['sometimes', 'numeric'],
            'reorder_level' => ['sometimes', 'numeric'],
            'reorder_quantity' => ['sometimes', 'numeric'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $item->update($data);
        return response()->json($item->fresh());
    }

    public function destroyItem(InventoryItem $item): JsonResponse
    {
        $item->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    public function stock(Request $request): JsonResponse
    {
        $query = $this->applyBranch(
            Inventory::with(['item:id,name,unit,cost_per_unit,reorder_level,category']),
            $request
        );

        $stock = $query->get();
        $stock->transform(function (Inventory $s) {
            $s->setAttribute('value', (float) $s->quantity * (float) optional($s->item)->cost_per_unit);
            $s->setAttribute('is_low', $s->item && (float) $s->quantity <= (float) $s->item->reorder_level);
            return $s;
        });
        return response()->json($stock);
    }

    public function adjust(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'type' => ['required', 'in:purchase,adjustment,waste,transfer,return'],
            'quantity' => ['required', 'numeric'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $inv = Inventory::firstOrCreate(
            ['branch_id' => $data['branch_id'], 'inventory_item_id' => $data['inventory_item_id']],
            ['quantity' => 0]
        );

        DB::transaction(function () use ($inv, $data, $request) {
            $delta = (float) $data['quantity'];
            $inv->increment('quantity', $delta);
            InventoryMovement::create([
                'inventory_id' => $inv->id,
                'type' => $data['type'],
                'quantity' => $delta,
                'unit_cost' => $data['unit_cost'] ?? 0,
                'total_cost' => abs($delta) * (float) ($data['unit_cost'] ?? 0),
                'user_id' => $request->user()?->id,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return response()->json($inv->fresh('item'));
    }

    public function movements(Request $request): JsonResponse
    {
        $query = InventoryMovement::with(['inventory.item:id,name', 'inventory.branch:id,name', 'user:id,name'])
            ->orderByDesc('id');

        $user = $request->user();
        if (!$user->isSuperAdmin()) {
            $query->whereHas('inventory.branch', fn($q) => $q->where('restaurant_id', $user->restaurant_id));
        }
        if ($request->filled('branch_id')) {
            $query->whereHas('inventory', fn($q) => $q->where('branch_id', $request->integer('branch_id')));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        return response()->json($query->paginate($request->integer('per_page', 25)));
    }

    public function lowStock(Request $request): JsonResponse
    {
        $query = $this->applyBranch(
            Inventory::with('item:id,name,unit,reorder_level,cost_per_unit')
                ->join('inventory_items', 'inventory.inventory_item_id', '=', 'inventory_items.id')
                ->whereRaw('inventory.quantity <= inventory_items.reorder_level')
                ->select('inventory.*'),
            $request
        );
        return response()->json($query->limit(100)->get());
    }
}
