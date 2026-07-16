<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyTenant(Supplier::query(), $request);
        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'ilike', "%$search%")->orWhere('phone', 'ilike', "%$search%"));
        }
        return response()->json($query->orderBy('name')->paginate($request->integer('per_page', 25)));
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json($supplier);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string'],
            'payment_terms' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
        $data['restaurant_id'] = $this->tenantId($request);
        return response()->json(Supplier::create($data + ['is_active' => true]), 201);
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string'],
            'contact_person' => ['sometimes', 'nullable', 'string'],
            'phone' => ['sometimes', 'nullable', 'string'],
            'email' => ['sometimes', 'nullable', 'email'],
            'address' => ['sometimes', 'nullable', 'string'],
            'tax_number' => ['sometimes', 'nullable', 'string'],
            'payment_terms' => ['sometimes', 'nullable', 'string'],
            'rating' => ['sometimes', 'numeric', 'min:0', 'max:5'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);
        $supplier->update($data);
        return response()->json($supplier->fresh());
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        $supplier->delete();
        return response()->json(['message' => 'تم الحذف']);
    }
}
