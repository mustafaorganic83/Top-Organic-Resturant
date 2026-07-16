<?php

namespace App\Services;

use App\Models\NutritionProfile;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\Ingredient;
use App\Models\Allergen;

class NutritionService
{
    /**
     * Create nutrition profile
     */
    public function createNutritionProfile(array $data): NutritionProfile
    {
        return NutritionProfile::create([
            'ingredient_id' => $data['ingredient_id'] ?? null,
            'recipe_id' => $data['recipe_id'] ?? null,
            'menu_item_id' => $data['menu_item_id'] ?? null,
            'serving_size' => $data['serving_size'],
            'serving_unit' => $data['serving_unit'],
            'calories' => $data['calories'],
            'total_fat' => $data['total_fat'],
            'saturated_fat' => $data['saturated_fat'] ?? null,
            'trans_fat' => $data['trans_fat'] ?? null,
            'cholesterol' => $data['cholesterol'] ?? null,
            'sodium' => $data['sodium'] ?? null,
            'total_carbs' => $data['total_carbs'],
            'dietary_fiber' => $data['dietary_fiber'] ?? null,
            'sugars' => $data['sugars'] ?? null,
            'protein' => $data['protein'],
            'vitamin_a' => $data['vitamin_a'] ?? null,
            'vitamin_c' => $data['vitamin_c'] ?? null,
            'calcium' => $data['calcium'] ?? null,
            'iron' => $data['iron'] ?? null,
        ]);
    }

    /**
     * Calculate nutrition from recipe
     */
    public function calculateFromRecipe(Recipe $recipe): array
    {
        $recipe->load('recipeIngredients.ingredient.nutritionProfile');

        $nutrition = [
            'calories' => 0,
            'total_fat' => 0,
            'saturated_fat' => 0,
            'carbs' => 0,
            'fiber' => 0,
            'sugars' => 0,
            'protein' => 0,
            'sodium' => 0,
        ];

        foreach ($recipe->recipeIngredients as $recipeIngredient) {
            if ($recipeIngredient->ingredient) {
                $ingredient = $recipeIngredient->ingredient;
                
                // Factor based on quantity (nutrition is per 100g/100ml)
                $factor = $recipeIngredient->net_quantity / 100;
                
                $nutrition['calories'] += ($ingredient->calories ?? 0) * $factor;
                $nutrition['total_fat'] += ($ingredient->fat ?? 0) * $factor;
                $nutrition['carbs'] += ($ingredient->carbs ?? 0) * $factor;
                $nutrition['fiber'] += ($ingredient->fiber ?? 0) * $factor;
                $nutrition['sugars'] += ($ingredient->sugar ?? 0) * $factor;
                $nutrition['protein'] += ($ingredient->protein ?? 0) * $factor;
                $nutrition['sodium'] += ($ingredient->sodium ?? 0) * $factor;
            }
        }

        return $nutrition;
    }

    /**
     * Get allergens for menu item
     */
    public function getAllergensForMenuItem(MenuItem $menuItem): array
    {
        $allergens = [];

        if ($menuItem->allergens) {
            $allergens = $menuItem->allergens;
        } elseif ($menuItem->recipe_id) {
            $recipe = $menuItem->recipe;
            if ($recipe && $recipe->allergens) {
                $allergens = $recipe->allergens;
            }
        }

        return Allergen::whereIn('code', $allergens)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->toArray();
    }

    /**
     * Calculate daily value percentage
     */
    public function calculateDailyValue(string $nutrient, float $amount): float
    {
        $dailyValues = [
            'calories' => 2000,
            'total_fat' => 65,      // grams
            'saturated_fat' => 20,  // grams
            'cholesterol' => 300,   // mg
            'sodium' => 2400,       // mg
            'carbs' => 300,         // grams
            'fiber' => 25,          // grams
            'protein' => 50,        // grams
        ];

        if (!isset($dailyValues[$nutrient])) {
            return 0;
        }

        return round(($amount / $dailyValues[$nutrient]) * 100, 1);
    }

    /**
     * Generate nutrition label data
     */
    public function generateNutritionLabel(MenuItem $menuItem): array
    {
        return [
            'serving_size' => '1 portion',
            'servings_per_container' => 1,
            'calories' => $menuItem->calories,
            'total_fat' => [
                'amount' => $menuItem->fat,
                'unit' => 'g',
                'daily_value' => $this->calculateDailyValue('total_fat', $menuItem->fat),
            ],
            'carbs' => [
                'amount' => $menuItem->carbs,
                'unit' => 'g',
                'daily_value' => $this->calculateDailyValue('carbs', $menuItem->carbs),
            ],
            'protein' => [
                'amount' => $menuItem->protein,
                'unit' => 'g',
                'daily_value' => $this->calculateDailyValue('protein', $menuItem->protein),
            ],
            'allergens' => $this->getAllergensForMenuItem($menuItem),
        ];
    }
}
