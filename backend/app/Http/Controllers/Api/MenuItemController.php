<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyTenant(MenuItem::query()->with('category:id,name,color,icon'), $request);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'ilike', "%$search%")->orWhere('name_en', 'ilike', "%$search%"));
        }
        if ($request->boolean('available_only')) {
            $query->where('is_available', true);
        }

        return response()->json($query->orderBy('sort_order')->orderBy('name')->paginate($request->integer('per_page', 50)));
    }

    public function show(MenuItem $menuItem): JsonResponse
    {
        return response()->json($menuItem->load(['category', 'variants', 'modifiers', 'recipe.inventoryItem']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:menu_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'calories' => ['nullable', 'integer', 'min:0'],
            'preparation_time' => ['nullable', 'integer', 'min:1'],
            'ingredients' => ['nullable', 'array'],
            'allergens' => ['nullable', 'array'],
            'tags' => ['nullable', 'array'],
            'is_available' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_spicy' => ['nullable', 'boolean'],
            'is_vegetarian' => ['nullable', 'boolean'],
            'is_vegan' => ['nullable', 'boolean'],
            'kitchen_station' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $data['restaurant_id'] = $this->tenantId($request);
        $item = MenuItem::create($data);
        return response()->json($item->load('category'), 201);
    }

    public function update(Request $request, MenuItem $menuItem): JsonResponse
    {
        $this->authorizeOwnership($request, $menuItem);

        $data = $request->validate([
            'category_id' => ['sometimes', 'exists:menu_categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'description_en' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'cost' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'calories' => ['sometimes', 'nullable', 'integer'],
            'preparation_time' => ['sometimes', 'nullable', 'integer'],
            'ingredients' => ['sometimes', 'nullable', 'array'],
            'allergens' => ['sometimes', 'nullable', 'array'],
            'tags' => ['sometimes', 'nullable', 'array'],
            'is_available' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_spicy' => ['sometimes', 'boolean'],
            'is_vegetarian' => ['sometimes', 'boolean'],
            'is_vegan' => ['sometimes', 'boolean'],
            'kitchen_station' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'integer'],
        ]);
        $menuItem->update($data);
        return response()->json($menuItem->fresh('category'));
    }

    public function destroy(Request $request, MenuItem $menuItem): JsonResponse
    {
        $this->authorizeOwnership($request, $menuItem);
        $menuItem->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    public function toggleAvailability(Request $request, MenuItem $menuItem): JsonResponse
    {
        $this->authorizeOwnership($request, $menuItem);
        $menuItem->update(['is_available' => !$menuItem->is_available]);
        return response()->json($menuItem->fresh());
    }

    private function authorizeOwnership(Request $request, MenuItem $item): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $item->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
