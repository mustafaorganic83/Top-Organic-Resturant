<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = $this->applyBranch(
            $this->applyTenant(Employee::with('branch:id,name', 'user:id,name,email'), $request),
            $request
        );
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('position')) {
            $query->where('position', $request->input('position'));
        }
        if ($search = $request->input('search')) {
            $query->where(fn($q) => $q->where('name', 'like', "%$search%")
                ->orWhere('phone', 'like', "%$search%")
                ->orWhere('employee_code', 'like', "%$search%"));
        }
        return response()->json($query->orderBy('name')->paginate($request->integer('per_page', 25)));
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json($employee->load(['branch:id,name', 'user:id,name,email']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'position' => ['required', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'hire_date' => ['required', 'date'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'salary_type' => ['nullable', 'in:monthly,hourly'],
            'bank_name' => ['nullable', 'string'],
            'bank_account' => ['nullable', 'string'],
            'emergency_name' => ['nullable', 'string'],
            'emergency_phone' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
        $data['restaurant_id'] = $this->tenantId($request);
        abort_unless($data['restaurant_id'], 422, 'restaurant_id مطلوب');
        $data['status'] = Employee::STATUS_ACTIVE;

        return response()->json(Employee::create($data), 201);
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $this->authorizeOwnership($request, $employee);
        $data = $request->validate([
            'branch_id' => ['sometimes', 'nullable', 'exists:branches,id'],
            'user_id' => ['sometimes', 'nullable', 'exists:users,id'],
            'employee_code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'name' => ['sometimes', 'string'],
            'phone' => ['sometimes', 'nullable', 'string'],
            'email' => ['sometimes', 'nullable', 'email'],
            'national_id' => ['sometimes', 'nullable', 'string'],
            'position' => ['sometimes', 'string'],
            'department' => ['sometimes', 'nullable', 'string'],
            'base_salary' => ['sometimes', 'numeric'],
            'salary_type' => ['sometimes', 'in:monthly,hourly'],
            'bank_name' => ['sometimes', 'nullable', 'string'],
            'bank_account' => ['sometimes', 'nullable', 'string'],
            'emergency_name' => ['sometimes', 'nullable', 'string'],
            'emergency_phone' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'in:active,on_leave,terminated'],
            'termination_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);
        $employee->update($data);
        return response()->json($employee->fresh());
    }

    public function destroy(Request $request, Employee $employee): JsonResponse
    {
        $this->authorizeOwnership($request, $employee);
        $employee->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    private function authorizeOwnership(Request $request, Employee $employee): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $employee->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
