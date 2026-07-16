<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuCategoryController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyTenant(MenuCategory::query()->withCount('items'), $request);

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        return response()->json($query->orderBy('sort_order')->orderBy('name')->get());
    }

    public function show(MenuCategory $menuCategory): JsonResponse
    {
        return response()->json($menuCategory->loadCount('items'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:20'],
            'cuisine_type' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['restaurant_id'] = $this->tenantId($request);
        return response()->json(MenuCategory::create($data), 201);
    }

    public function update(Request $request, MenuCategory $menuCategory): JsonResponse
    {
        $this->authorizeOwnership($request, $menuCategory);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'icon' => ['sometimes', 'nullable', 'string'],
            'image' => ['sometimes', 'nullable', 'string'],
            'color' => ['sometimes', 'nullable', 'string'],
            'cuisine_type' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $menuCategory->update($data);
        return response()->json($menuCategory->fresh());
    }

    public function destroy(Request $request, MenuCategory $menuCategory): JsonResponse
    {
        $this->authorizeOwnership($request, $menuCategory);
        $menuCategory->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    private function authorizeOwnership(Request $request, MenuCategory $category): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $category->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
