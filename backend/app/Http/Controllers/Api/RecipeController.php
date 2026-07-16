<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use App\Models\Ingredient;
use App\Services\RecipeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    public function __construct(
        protected RecipeService $recipeService
    ) {}

    /**
     * Get all recipes
     */
    public function index(Request $request): JsonResponse
    {
        $query = Recipe::with('recipeIngredients.ingredient')
            ->where('restaurant_id', $request->restaurant_id)
            ->where('is_current_version', true);

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('name_en', 'like', "%{$request->search}%");
            });
        }

        $recipes = $query->latest()->paginate($request->per_page ?? 50);

        return response()->json($recipes);
    }

    /**
     * Create recipe
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|uuid',
            'name' => 'required|string|max:255',
            'yield_quantity' => 'required|numeric|min:0',
            'yield_unit' => 'required|string',
            'portions' => 'required|integer|min:1',
            'ingredients' => 'required|array|min:1',
            'ingredients.*.ingredient_id' => 'required_without:ingredients.*.sub_recipe_id|uuid',
            'ingredients.*.quantity' => 'required|numeric|min:0',
            'ingredients.*.unit' => 'required|string',
        ]);

        $recipe = $this->recipeService->createRecipe($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Recipe created successfully',
            'data' => $recipe,
        ], 201);
    }

    /**
     * Get single recipe
     */
    public function show(string $id): JsonResponse
    {
        $recipe = Recipe::with([
            'recipeIngredients.ingredient',
            'recipeIngredients.subRecipe',
            'versions' => function ($q) {
                $q->latest()->limit(10);
            }
        ])->findOrFail($id);

        return response()->json($recipe);
    }

    /**
     * Update recipe (creates new version)
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $recipe = Recipe::findOrFail($id);

        $newRecipe = $this->recipeService->updateRecipe(
            $recipe,
            $request->all(),
            $request->change_notes
        );

        return response()->json([
            'success' => true,
            'message' => 'Recipe updated (new version created)',
            'data' => $newRecipe,
        ]);
    }

    /**
     * Calculate recipe cost
     */
    public function calculateCost(string $id): JsonResponse
    {
        $recipe = Recipe::findOrFail($id);
        $updated = $this->recipeService->calculateRecipeCosts($recipe);

        return response()->json([
            'success' => true,
            'data' => [
                'ingredient_cost' => $updated->ingredient_cost,
                'labor_cost' => $updated->labor_cost,
                'overhead_cost' => $updated->overhead_cost,
                'total_cost' => $updated->total_cost,
                'cost_per_portion' => $updated->cost_per_portion,
            ],
        ]);
    }

    /**
     * Calculate recipe nutrition
     */
    public function calculateNutrition(string $id): JsonResponse
    {
        $recipe = Recipe::findOrFail($id);
        $updated = $this->recipeService->calculateRecipeNutrition($recipe);

        return response()->json([
            'success' => true,
            'data' => [
                'total_calories' => $updated->total_calories,
                'total_protein' => $updated->total_protein,
                'total_carbs' => $updated->total_carbs,
                'total_fat' => $updated->total_fat,
                'calories_per_portion' => $updated->calories_per_portion,
                'protein_per_portion' => $updated->protein_per_portion,
                'carbs_per_portion' => $updated->carbs_per_portion,
                'fat_per_portion' => $updated->fat_per_portion,
                'allergens' => $updated->allergens,
            ],
        ]);
    }

    /**
     * Get recipe versions
     */
    public function versions(string $id): JsonResponse
    {
        $versions = \App\Models\RecipeVersion::where('recipe_id', $id)
            ->orderBy('version_number', 'desc')
            ->get();

        return response()->json($versions);
    }

    /**
     * Get recipe cost history
     */
    public function costHistory(string $id): JsonResponse
    {
        $history = \App\Models\RecipeCostHistory::where('recipe_id', $id)
            ->orderBy('recorded_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json($history);
    }

    /**
     * Get all ingredients
     */
    public function getIngredients(Request $request): JsonResponse
    {
        $query = Ingredient::where('restaurant_id', $request->restaurant_id);

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('name_en', 'like', "%{$request->search}%")
                  ->orWhere('sku', 'like', "%{$request->search}%");
            });
        }

        $ingredients = $query->orderBy('name')->paginate($request->per_page ?? 100);

        return response()->json($ingredients);
    }

    /**
     * Create ingredient
     */
    public function createIngredient(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|uuid',
            'name' => 'required|string|max:255',
            'type' => 'required|in:raw,semi_finished,finished',
            'base_unit' => 'required|string',
            'unit_cost' => 'required|numeric|min:0',
        ]);

        $ingredient = Ingredient::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Ingredient created successfully',
            'data' => $ingredient,
        ], 201);
    }

    /**
     * Update ingredient
     */
    public function updateIngredient(Request $request, string $id): JsonResponse
    {
        $ingredient = Ingredient::findOrFail($id);
        $ingredient->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Ingredient updated successfully',
            'data' => $ingredient,
        ]);
    }
}
