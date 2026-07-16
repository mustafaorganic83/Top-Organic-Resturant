<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Ingredient;
use App\Models\RecipeVersion;
use App\Models\RecipeCostHistory;
use App\Models\InventoryConsumptionLog;
use Illuminate\Support\Facades\DB;

class RecipeService
{
    /**
     * Create new recipe
     */
    public function createRecipe(array $data): Recipe
    {
        return DB::transaction(function () use ($data) {
            $recipe = Recipe::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'],
                'name' => $data['name'],
                'name_en' => $data['name_en'] ?? null,
                'description' => $data['description'] ?? null,
                'type' => $data['type'] ?? 'menu_item',
                'yield_quantity' => $data['yield_quantity'],
                'yield_unit' => $data['yield_unit'],
                'portions' => $data['portions'] ?? 1,
                'prep_time' => $data['prep_time'] ?? null,
                'cook_time' => $data['cook_time'] ?? null,
                'preparation_method' => $data['preparation_method'] ?? null,
                'steps' => $data['steps'] ?? null,
                'expected_waste_percentage' => $data['expected_waste_percentage'] ?? 0,
                'auto_deduct_inventory' => $data['auto_deduct_inventory'] ?? true,
                'version' => 1,
                'is_current_version' => true,
                'created_by' => auth()->id(),
            ]);

            // Add ingredients
            if (!empty($data['ingredients'])) {
                $this->addIngredientsToRecipe($recipe, $data['ingredients']);
            }

            // Calculate costs
            $this->calculateRecipeCosts($recipe);

            // Calculate nutrition
            $this->calculateRecipeNutrition($recipe);

            // Create initial version
            $this->createRecipeVersion($recipe, 'Initial version');

            return $recipe->fresh(['ingredients', 'recipeIngredients']);
        });
    }

    /**
     * Add ingredients to recipe
     */
    public function addIngredientsToRecipe(Recipe $recipe, array $ingredients): void
    {
        foreach ($ingredients as $ingredientData) {
            $ingredient = null;
            $subRecipe = null;
            $unitCost = 0;

            if (!empty($ingredientData['ingredient_id'])) {
                $ingredient = Ingredient::findOrFail($ingredientData['ingredient_id']);
                $unitCost = $ingredient->unit_cost;
            } elseif (!empty($ingredientData['sub_recipe_id'])) {
                $subRecipe = Recipe::findOrFail($ingredientData['sub_recipe_id']);
                $unitCost = $subRecipe->cost_per_portion;
            }

            $quantity = $ingredientData['quantity'];
            $wastePercentage = $ingredientData['waste_percentage'] ?? 0;
            $netQuantity = $quantity * (1 - $wastePercentage / 100);
            $totalCost = $quantity * $unitCost;

            RecipeIngredient::create([
                'recipe_id' => $recipe->id,
                'ingredient_id' => $ingredientData['ingredient_id'] ?? null,
                'sub_recipe_id' => $ingredientData['sub_recipe_id'] ?? null,
                'quantity' => $quantity,
                'unit' => $ingredientData['unit'],
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'waste_percentage' => $wastePercentage,
                'net_quantity' => $netQuantity,
                'preparation_note' => $ingredientData['preparation_note'] ?? null,
                'is_optional' => $ingredientData['is_optional'] ?? false,
                'sort_order' => $ingredientData['sort_order'] ?? 0,
            ]);
        }
    }

    /**
     * Calculate recipe costs
     */
    public function calculateRecipeCosts(Recipe $recipe): Recipe
    {
        $recipe->load('recipeIngredients');

        // Sum ingredient costs
        $ingredientCost = $recipe->recipeIngredients->sum('total_cost');

        // Calculate total time
        $totalTime = ($recipe->prep_time ?? 0) + ($recipe->cook_time ?? 0);

        // Labor cost (simplified - you can make this more complex)
        $laborCostPerMinute = 500; // 500 IQD per minute (example)
        $laborCost = $totalTime * $laborCostPerMinute;

        // Overhead cost (10% of ingredient + labor)
        $overheadCost = ($ingredientCost + $laborCost) * 0.1;

        // Total cost
        $totalCost = $ingredientCost + $laborCost + $overheadCost;

        // Cost per portion
        $costPerPortion = $recipe->portions > 0 ? $totalCost / $recipe->portions : $totalCost;

        $recipe->update([
            'ingredient_cost' => $ingredientCost,
            'labor_cost' => $laborCost,
            'overhead_cost' => $overheadCost,
            'total_cost' => $totalCost,
            'cost_per_portion' => $costPerPortion,
            'total_time' => $totalTime,
        ]);

        return $recipe;
    }

    /**
     * Calculate recipe nutrition
     */
    public function calculateRecipeNutrition(Recipe $recipe): Recipe
    {
        $recipe->load('recipeIngredients.ingredient');

        $totalCalories = 0;
        $totalProtein = 0;
        $totalCarbs = 0;
        $totalFat = 0;
        $allergens = [];

        foreach ($recipe->recipeIngredients as $recipeIngredient) {
            if ($recipeIngredient->ingredient) {
                $ingredient = $recipeIngredient->ingredient;
                
                // Calculate based on quantity (nutrition is per 100g/100ml)
                $factor = $recipeIngredient->net_quantity / 100;
                
                $totalCalories += ($ingredient->calories ?? 0) * $factor;
                $totalProtein += ($ingredient->protein ?? 0) * $factor;
                $totalCarbs += ($ingredient->carbs ?? 0) * $factor;
                $totalFat += ($ingredient->fat ?? 0) * $factor;

                // Collect allergens
                if ($ingredient->allergens) {
                    $allergens = array_merge($allergens, $ingredient->allergens);
                }
            }
        }

        // Remove duplicates
        $allergens = array_unique($allergens);

        $recipe->update([
            'total_calories' => $totalCalories,
            'total_protein' => $totalProtein,
            'total_carbs' => $totalCarbs,
            'total_fat' => $totalFat,
            'calories_per_portion' => $recipe->portions > 0 ? $totalCalories / $recipe->portions : 0,
            'protein_per_portion' => $recipe->portions > 0 ? $totalProtein / $recipe->portions : 0,
            'carbs_per_portion' => $recipe->portions > 0 ? $totalCarbs / $recipe->portions : 0,
            'fat_per_portion' => $recipe->portions > 0 ? $totalFat / $recipe->portions : 0,
            'allergens' => $allergens,
        ]);

        return $recipe;
    }

    /**
     * Create recipe version
     */
    public function createRecipeVersion(Recipe $recipe, string $notes = null, string $reason = null): RecipeVersion
    {
        $recipe->load('recipeIngredients');

        return RecipeVersion::create([
            'recipe_id' => $recipe->id,
            'version_number' => $recipe->version,
            'recipe_data' => $recipe->toArray(),
            'ingredients_data' => $recipe->recipeIngredients->toArray(),
            'change_notes' => $notes,
            'change_reason' => $reason,
            'total_cost' => $recipe->total_cost,
            'cost_per_portion' => $recipe->cost_per_portion,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Update recipe (creates new version)
     */
    public function updateRecipe(Recipe $recipe, array $data, string $changeNotes = null): Recipe
    {
        return DB::transaction(function () use ($recipe, $data, $changeNotes) {
            // Increment version
            $newVersion = $recipe->version + 1;

            // Mark old version as not current
            $recipe->update(['is_current_version' => false]);

            // Create new version (duplicate)
            $newRecipe = $recipe->replicate();
            $newRecipe->version = $newVersion;
            $newRecipe->is_current_version = true;
            $newRecipe->parent_recipe_id = $recipe->id;
            $newRecipe->fill($data);
            $newRecipe->save();

            // Copy ingredients if not updating them
            if (empty($data['ingredients'])) {
                foreach ($recipe->recipeIngredients as $ingredient) {
                    $newIngredient = $ingredient->replicate();
                    $newIngredient->recipe_id = $newRecipe->id;
                    $newIngredient->save();
                }
            } else {
                $this->addIngredientsToRecipe($newRecipe, $data['ingredients']);
            }

            // Recalculate costs
            $this->calculateRecipeCosts($newRecipe);
            $this->calculateRecipeNutrition($newRecipe);

            // Create version record
            $this->createRecipeVersion($newRecipe, $changeNotes, $data['change_reason'] ?? 'improvement');

            return $newRecipe->fresh(['ingredients', 'recipeIngredients']);
        });
    }

    /**
     * Consume inventory for recipe
     */
    public function consumeInventory(Recipe $recipe, int $portions = 1, ?string $orderId = null): void
    {
        if (!$recipe->auto_deduct_inventory) {
            return;
        }

        $recipe->load('recipeIngredients.ingredient');

        foreach ($recipe->recipeIngredients as $recipeIngredient) {
            if ($recipeIngredient->ingredient) {
                $ingredient = $recipeIngredient->ingredient;
                
                // Calculate quantity to consume based on portions
                $quantityPerPortion = $recipeIngredient->net_quantity / $recipe->portions;
                $quantityToConsume = $quantityPerPortion * $portions;

                // Deduct from stock
                $ingredient->decrement('current_stock', $quantityToConsume);

                // Log consumption
                InventoryConsumptionLog::create([
                    'tenant_id' => tenant('id'),
                    'restaurant_id' => $recipe->restaurant_id,
                    'branch_id' => auth()->user()->branch_id ?? null,
                    'ingredient_id' => $ingredient->id,
                    'recipe_id' => $recipe->id,
                    'order_id' => $orderId,
                    'quantity_consumed' => $quantityToConsume,
                    'unit' => $recipeIngredient->unit,
                    'unit_cost' => $ingredient->unit_cost,
                    'total_cost' => $quantityToConsume * $ingredient->unit_cost,
                    'is_automatic' => true,
                    'consumed_at' => now(),
                    'recorded_by' => auth()->id(),
                ]);
            }
        }
    }
}
