<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RecipeController extends Controller
{
    /**
     * Display a listing of recipes.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Recipe::query()
            ->with(['ingredients', 'steps'])
            ->where('is_active', true);

        // Filter by restaurant
        if ($request->has('restaurant_id')) {
            $query->where('restaurant_id', $request->restaurant_id);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $recipes = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return response()->json($recipes);
    }

    /**
     * Store a newly created recipe.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:recipes',
            'type' => 'required|in:dish,drink,dessert,sauce,base,prep',
            'prep_time_minutes' => 'integer|min:0',
            'cook_time_minutes' => 'integer|min:0',
            'yield_quantity' => 'numeric|min:0',
            'yield_unit' => 'string|max:50',
            'description' => 'nullable|string',
            'instructions' => 'nullable|string',
            'ingredients' => 'array',
            'steps' => 'array',
        ]);

        $recipe = Recipe::create($validated);

        // Create ingredients if provided
        if (isset($validated['ingredients'])) {
            foreach ($validated['ingredients'] as $ingredient) {
                $recipe->ingredients()->create($ingredient);
            }
        }

        // Create steps if provided
        if (isset($validated['steps'])) {
            foreach ($validated['steps'] as $step) {
                $recipe->steps()->create($step);
            }
        }

        // Calculate cost
        $recipe->calculateCost();

        return response()->json([
            'message' => 'تم إنشاء الوصفة بنجاح',
            'recipe' => $recipe->load(['ingredients', 'steps']),
        ], 201);
    }

    /**
     * Display the specified recipe.
     */
    public function show(Recipe $recipe): JsonResponse
    {
        return response()->json(
            $recipe->load(['ingredients.inventoryItem', 'steps'])
        );
    }

    /**
     * Update the specified recipe.
     */
    public function update(Request $request, Recipe $recipe): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'string|max:255',
            'type' => 'in:dish,drink,dessert,sauce,base,prep',
            'prep_time_minutes' => 'integer|min:0',
            'cook_time_minutes' => 'integer|min:0',
            'yield_quantity' => 'numeric|min:0',
            'description' => 'nullable|string',
            'instructions' => 'nullable|string',
        ]);

        $recipe->update($validated);

        return response()->json([
            'message' => 'تم تحديث الوصفة بنجاح',
            'recipe' => $recipe,
        ]);
    }

    /**
     * Remove the specified recipe.
     */
    public function destroy(Recipe $recipe): JsonResponse
    {
        $recipe->delete();

        return response()->json([
            'message' => 'تم حذف الوصفة بنجاح',
        ]);
    }

    /**
     * Calculate recipe cost
     */
    public function calculateCost(Recipe $recipe): JsonResponse
    {
        $cost = $recipe->calculateCost();

        return response()->json([
            'total_cost' => $cost['total_cost'],
            'cost_per_serving' => $cost['cost_per_serving'],
            'suggested_price' => $cost['suggested_price'],
            'food_cost_percent' => $cost['food_cost_percent'],
        ]);
    }
}
