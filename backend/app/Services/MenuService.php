<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Models\ModifierGroup;
use App\Models\Modifier;
use App\Models\MenuItemSize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MenuService
{
    public function __construct(
        protected RecipeService $recipeService
    ) {}

    /**
     * Create menu category
     */
    public function createCategory(array $data): MenuCategory
    {
        return MenuCategory::create([
            'tenant_id' => tenant('id'),
            'restaurant_id' => $data['restaurant_id'],
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'name_en' => $data['name_en'] ?? null,
            'description' => $data['description'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'image_url' => $data['image_url'] ?? null,
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
            'is_visible_in_menu' => $data['is_visible_in_menu'] ?? true,
            'is_visible_in_pos' => $data['is_visible_in_pos'] ?? true,
            'available_days' => $data['available_days'] ?? null,
            'available_from' => $data['available_from'] ?? null,
            'available_until' => $data['available_until'] ?? null,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Create menu item
     */
    public function createMenuItem(array $data): MenuItem
    {
        return DB::transaction(function () use ($data) {
            // Upload image if provided
            $imageUrl = null;
            if (!empty($data['image'])) {
                $imageUrl = $this->uploadImage($data['image']);
            }

            $menuItem = MenuItem::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'],
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'name_en' => $data['name_en'] ?? null,
                'description' => $data['description'] ?? null,
                'description_en' => $data['description_en'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'price' => $data['price'],
                'cost' => $data['cost'] ?? null,
                'image_url' => $imageUrl,
                'images' => $data['images'] ?? null,
                'video_url' => $data['video_url'] ?? null,
                'sku' => $data['sku'] ?? $this->generateSKU(),
                'barcode' => $data['barcode'] ?? null,
                'kitchen_station' => $data['kitchen_station'] ?? null,
                'preparation_time' => $data['preparation_time'] ?? null,
                'cooking_time' => $data['cooking_time'] ?? null,
                'is_available' => $data['is_available'] ?? true,
                'is_featured' => $data['is_featured'] ?? false,
                'is_popular' => $data['is_popular'] ?? false,
                'is_new' => $data['is_new'] ?? false,
                'track_inventory' => $data['track_inventory'] ?? false,
                'stock_quantity' => $data['stock_quantity'] ?? null,
                'low_stock_threshold' => $data['low_stock_threshold'] ?? null,
                'unit' => $data['unit'] ?? 'piece',
                'recipe_id' => $data['recipe_id'] ?? null,
                'has_recipe' => !empty($data['recipe_id']),
                'tags' => $data['tags'] ?? null,
                'allergens' => $data['allergens'] ?? null,
                'sort_order' => $data['sort_order'] ?? 0,
                'created_by' => auth()->id(),
            ]);

            // Add sizes if provided
            if (!empty($data['sizes'])) {
                $this->addSizesToMenuItem($menuItem, $data['sizes']);
            }

            // Link modifiers if provided
            if (!empty($data['modifier_groups'])) {
                $this->linkModifiersToMenuItem($menuItem, $data['modifier_groups']);
            }

            // If has recipe, sync nutrition and cost from recipe
            if ($menuItem->recipe_id) {
                $this->syncFromRecipe($menuItem);
            }

            return $menuItem->fresh(['sizes', 'modifierGroups']);
        });
    }

    /**
     * Add sizes to menu item
     */
    public function addSizesToMenuItem(MenuItem $menuItem, array $sizes): void
    {
        foreach ($sizes as $sizeData) {
            MenuItemSize::create([
                'menu_item_id' => $menuItem->id,
                'name' => $sizeData['name'],
                'name_en' => $sizeData['name_en'] ?? null,
                'code' => $sizeData['code'] ?? null,
                'price' => $sizeData['price'],
                'price_adjustment' => $sizeData['price_adjustment'] ?? 0,
                'serving_size' => $sizeData['serving_size'] ?? null,
                'serving_unit' => $sizeData['serving_unit'] ?? null,
                'is_default' => $sizeData['is_default'] ?? false,
                'is_available' => $sizeData['is_available'] ?? true,
                'sort_order' => $sizeData['sort_order'] ?? 0,
            ]);
        }
    }

    /**
     * Link modifiers to menu item
     */
    public function linkModifiersToMenuItem(MenuItem $menuItem, array $modifierGroupIds): void
    {
        foreach ($modifierGroupIds as $index => $groupId) {
            $menuItem->modifierGroups()->attach($groupId, ['sort_order' => $index]);
        }
    }

    /**
     * Create modifier group
     */
    public function createModifierGroup(array $data): ModifierGroup
    {
        return DB::transaction(function () use ($data) {
            $group = ModifierGroup::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'],
                'name' => $data['name'],
                'name_en' => $data['name_en'] ?? null,
                'selection_type' => $data['selection_type'] ?? 'multiple',
                'min_selections' => $data['min_selections'] ?? 0,
                'max_selections' => $data['max_selections'] ?? null,
                'is_required' => $data['is_required'] ?? false,
                'is_active' => $data['is_active'] ?? true,
                'created_by' => auth()->id(),
            ]);

            // Add modifiers
            if (!empty($data['modifiers'])) {
                foreach ($data['modifiers'] as $modifierData) {
                    Modifier::create([
                        'modifier_group_id' => $group->id,
                        'name' => $modifierData['name'],
                        'name_en' => $modifierData['name_en'] ?? null,
                        'price' => $modifierData['price'] ?? 0,
                        'cost' => $modifierData['cost'] ?? 0,
                        'is_default' => $modifierData['is_default'] ?? false,
                        'is_available' => $modifierData['is_available'] ?? true,
                        'sort_order' => $modifierData['sort_order'] ?? 0,
                    ]);
                }
            }

            return $group->fresh('modifiers');
        });
    }

    /**
     * Sync menu item from recipe
     */
    public function syncFromRecipe(MenuItem $menuItem): void
    {
        if (!$menuItem->recipe_id) {
            return;
        }

        $recipe = $menuItem->recipe;
        
        if ($recipe) {
            $menuItem->update([
                'cost' => $recipe->cost_per_portion,
                'calories' => $recipe->calories_per_portion,
                'protein' => $recipe->protein_per_portion,
                'carbs' => $recipe->carbs_per_portion,
                'fat' => $recipe->fat_per_portion,
                'allergens' => $recipe->allergens,
                'preparation_time' => $recipe->prep_time,
                'cooking_time' => $recipe->cook_time,
            ]);

            // Calculate profit margin
            if ($menuItem->price > 0 && $menuItem->cost > 0) {
                $profitMargin = (($menuItem->price - $menuItem->cost) / $menuItem->price) * 100;
                $menuItem->update(['profit_margin' => $profitMargin]);
            }
        }
    }

    /**
     * Upload image
     */
    protected function uploadImage($image): string
    {
        $path = $image->store('menu-items', 'public');
        return Storage::disk('public')->url($path);
    }

    /**
     * Generate SKU
     */
    protected function generateSKU(): string
    {
        return 'MENU-' . strtoupper(uniqid());
    }

    /**
     * Check if item is available
     */
    public function isAvailable(MenuItem $menuItem): bool
    {
        if (!$menuItem->is_available) {
            return false;
        }

        // Check day availability
        if ($menuItem->available_days) {
            $today = strtolower(now()->englishDayOfWeek);
            if (!in_array($today, $menuItem->available_days)) {
                return false;
            }
        }

        // Check time availability
        if ($menuItem->available_from && $menuItem->available_until) {
            $now = now()->format('H:i:s');
            if ($now < $menuItem->available_from || $now > $menuItem->available_until) {
                return false;
            }
        }

        // Check stock
        if ($menuItem->track_inventory && $menuItem->stock_quantity <= 0) {
            return false;
        }

        return true;
    }
}
