<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RestaurantController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Restaurant::query()->withCount(['branches', 'users']);

        if (!$user->isSuperAdmin()) {
            $query->where('id', $user->restaurant_id);
        }

        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'ilike', "%$search%")->orWhere('slug', 'ilike', "%$search%"));
        }

        return response()->json($query->latest()->paginate($request->integer('per_page', 15)));
    }

    public function show(Restaurant $restaurant): JsonResponse
    {
        $restaurant->loadCount(['branches', 'users']);
        return response()->json(['restaurant' => $restaurant]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'غير مسموح');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:restaurants,slug'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'subscription_plan' => ['nullable', 'string'],
        ]);

        $data['slug'] = $data['slug'] ?? Str::slug($data['name_en'] ?? $data['name']) . '-' . Str::random(4);

        $restaurant = Restaurant::create($data);
        return response()->json(['restaurant' => $restaurant], 201);
    }

    public function update(Request $request, Restaurant $restaurant): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['sometimes', 'nullable', 'string'],
            'email' => ['sometimes', 'nullable', 'email'],
            'phone' => ['sometimes', 'nullable', 'string'],
            'address' => ['sometimes', 'nullable', 'string'],
            'tax_number' => ['sometimes', 'nullable', 'string'],
            'tax_rate' => ['sometimes', 'nullable', 'numeric'],
            'currency' => ['sometimes', 'string'],
            'currency_symbol' => ['sometimes', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'settings' => ['sometimes', 'array'],
        ]);

        $restaurant->update($data);
        return response()->json(['restaurant' => $restaurant->fresh()]);
    }

    public function destroy(Request $request, Restaurant $restaurant): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'غير مسموح');
        $restaurant->delete();
        return response()->json(['message' => 'تم الحذف بنجاح']);
    }
}
