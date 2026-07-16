<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function __construct(
        protected MenuService $menuService
    ) {}

    /**
     * Get all categories
     */
    public function getCategories(Request $request): JsonResponse
    {
        $query = MenuCategory::with('subcategories')
            ->where('restaurant_id', $request->restaurant_id)
            ->whereNull('parent_id');

        if ($request->is_active !== null) {
            $query->where('is_active', $request->is_active);
        }

        $categories = $query->orderBy('sort_order')->get();

        return response()->json($categories);
    }

    /**
     * Create category
     */
    public function createCategory(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|uuid',
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ]);

        $category = $this->menuService->createCategory($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Category created successfully',
            'data' => $category,
        ], 201);
    }

    /**
     * Get menu items
     */
    public function getMenuItems(Request $request): JsonResponse
    {
        $query = MenuItem::with(['category', 'sizes', 'modifierGroups.modifiers'])
            ->where('restaurant_id', $request->restaurant_id);

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->is_available !== null) {
            $query->where('is_available', $request->is_available);
        }

        if ($request->is_featured !== null) {
            $query->where('is_featured', $request->is_featured);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('name_en', 'like', "%{$request->search}%")
                  ->orWhere('sku', 'like', "%{$request->search}%");
            });
        }

        $items = $query->orderBy('sort_order')->paginate($request->per_page ?? 50);

        return response()->json($items);
    }

    /**
     * Create menu item
     */
    public function createMenuItem(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|uuid',
            'category_id' => 'required|uuid|exists:menu_categories,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
        ]);

        $menuItem = $this->menuService->createMenuItem($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Menu item created successfully',
            'data' => $menuItem,
        ], 201);
    }

    /**
     * Get single menu item
     */
    public function getMenuItem(string $id): JsonResponse
    {
        $menuItem = MenuItem::with([
            'category',
            'sizes',
            'modifierGroups.modifiers',
            'recipe.recipeIngredients.ingredient'
        ])->findOrFail($id);

        return response()->json($menuItem);
    }

    /**
     * Update menu item
     */
    public function updateMenuItem(Request $request, string $id): JsonResponse
    {
        $menuItem = MenuItem::findOrFail($id);
        $menuItem->update($request->all());

        // Sync from recipe if recipe_id changed
        if ($request->has('recipe_id') && $menuItem->recipe_id) {
            $this->menuService->syncFromRecipe($menuItem);
        }

        return response()->json([
            'success' => true,
            'message' => 'Menu item updated successfully',
            'data' => $menuItem->fresh(),
        ]);
    }

    /**
     * Delete menu item
     */
    public function deleteMenuItem(string $id): JsonResponse
    {
        $menuItem = MenuItem::findOrFail($id);
        $menuItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Menu item deleted successfully',
        ]);
    }

    /**
     * Toggle availability
     */
    public function toggleAvailability(string $id): JsonResponse
    {
        $menuItem = MenuItem::findOrFail($id);
        $menuItem->update(['is_available' => !$menuItem->is_available]);

        return response()->json([
            'success' => true,
            'message' => 'Availability updated',
            'data' => $menuItem,
        ]);
    }

    /**
     * Bulk update availability
     */
    public function bulkUpdateAvailability(Request $request): JsonResponse
    {
        $request->validate([
            'item_ids' => 'required|array',
            'is_available' => 'required|boolean',
        ]);

        MenuItem::whereIn('id', $request->item_ids)
            ->update(['is_available' => $request->is_available]);

        return response()->json([
            'success' => true,
            'message' => 'Items updated successfully',
        ]);
    }

    /**
     * Get modifiers
     */
    public function getModifiers(Request $request): JsonResponse
    {
        $query = \App\Models\ModifierGroup::with('modifiers')
            ->where('restaurant_id', $request->restaurant_id);

        if ($request->is_active !== null) {
            $query->where('is_active', $request->is_active);
        }

        $groups = $query->get();

        return response()->json($groups);
    }

    /**
     * Create modifier group
     */
    public function createModifierGroup(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|uuid',
            'name' => 'required|string|max:255',
            'selection_type' => 'required|in:single,multiple',
            'modifiers' => 'required|array|min:1',
            'modifiers.*.name' => 'required|string',
        ]);

        $group = $this->menuService->createModifierGroup($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Modifier group created successfully',
            'data' => $group,
        ], 201);
    }
}
