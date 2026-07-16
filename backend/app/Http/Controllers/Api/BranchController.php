<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyTenant(Branch::query()->withCount(['tables', 'orders']), $request);

        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'ilike', "%$search%")->orWhere('code', 'ilike', "%$search%"));
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return response()->json($query->orderBy('name')->paginate($request->integer('per_page', 50)));
    }

    public function show(Branch $branch): JsonResponse
    {
        $branch->loadCount(['tables', 'orders', 'users']);
        return response()->json(['branch' => $branch]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'country' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'opening_time' => ['nullable', 'date_format:H:i'],
            'closing_time' => ['nullable', 'date_format:H:i'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'delivery_radius_km' => ['nullable', 'numeric', 'min:0'],
            'supports_dine_in' => ['nullable', 'boolean'],
            'supports_takeaway' => ['nullable', 'boolean'],
            'supports_delivery' => ['nullable', 'boolean'],
        ]);

        $data['restaurant_id'] = $this->tenantId($request);
        abort_unless($data['restaurant_id'], 422, 'restaurant_id مطلوب');

        $branch = Branch::create($data);
        return response()->json(['branch' => $branch], 201);
    }

    public function update(Request $request, Branch $branch): JsonResponse
    {
        $this->authorizeBranch($request, $branch);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'name_en' => ['sometimes', 'nullable', 'string'],
            'code' => ['sometimes', 'nullable', 'string'],
            'phone' => ['sometimes', 'nullable', 'string'],
            'email' => ['sometimes', 'nullable', 'email'],
            'address' => ['sometimes', 'nullable', 'string'],
            'city' => ['sometimes', 'nullable', 'string'],
            'latitude' => ['sometimes', 'nullable', 'numeric'],
            'longitude' => ['sometimes', 'nullable', 'numeric'],
            'opening_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'closing_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'delivery_fee' => ['sometimes', 'numeric', 'min:0'],
            'delivery_radius_km' => ['sometimes', 'numeric', 'min:0'],
            'supports_dine_in' => ['sometimes', 'boolean'],
            'supports_takeaway' => ['sometimes', 'boolean'],
            'supports_delivery' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'settings' => ['sometimes', 'array'],
        ]);

        $branch->update($data);
        return response()->json(['branch' => $branch->fresh()]);
    }

    public function destroy(Request $request, Branch $branch): JsonResponse
    {
        $this->authorizeBranch($request, $branch);
        $branch->delete();
        return response()->json(['message' => 'تم الحذف بنجاح']);
    }

    private function authorizeBranch(Request $request, Branch $branch): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $branch->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
