<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyTenant(Customer::query(), $request);

        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'ilike', "%$search%")->orWhere('phone', 'ilike', "%$search%")->orWhere('email', 'ilike', "%$search%"));
        }

        return response()->json($query->orderByDesc('id')->paginate($request->integer('per_page', 25)));
    }

    public function show(Customer $customer): JsonResponse
    {
        return response()->json($customer->loadCount('orders'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
            'notes' => ['nullable', 'string'],
        ]);
        $data['restaurant_id'] = $this->tenantId($request);

        $request->validate([
            'phone' => ['unique:customers,phone,NULL,id,restaurant_id,' . $data['restaurant_id']],
        ]);

        return response()->json(Customer::create($data + ['is_active' => true]), 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeOwnership($request, $customer);
        $data = $request->validate([
            'name' => ['sometimes', 'string'],
            'phone' => ['sometimes', 'string'],
            'email' => ['sometimes', 'nullable', 'email'],
            'address' => ['sometimes', 'nullable', 'string'],
            'city' => ['sometimes', 'nullable', 'string'],
            'latitude' => ['sometimes', 'nullable', 'numeric'],
            'longitude' => ['sometimes', 'nullable', 'numeric'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'gender' => ['sometimes', 'nullable', 'in:male,female'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $customer->update($data);
        return response()->json($customer->fresh());
    }

    public function destroy(Request $request, Customer $customer): JsonResponse
    {
        $this->authorizeOwnership($request, $customer);
        $customer->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    private function authorizeOwnership(Request $request, Customer $customer): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $customer->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
