<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Department;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HRController extends Controller
{
    public function __construct(
        protected EmployeeService $employeeService
    ) {}

    /**
     * Get all employees
     */
    public function getEmployees(Request $request): JsonResponse
    {
        $query = Employee::with(['department', 'position', 'manager'])
            ->where('restaurant_id', $request->restaurant_id);

        if ($request->department_id) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->employment_status) {
            $query->where('employment_status', $request->employment_status);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('first_name', 'like', "%{$request->search}%")
                  ->orWhere('last_name', 'like', "%{$request->search}%")
                  ->orWhere('employee_code', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $employees = $query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 50);

        return response()->json($employees);
    }

    /**
     * Create employee
     */
    public function createEmployee(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|uuid',
            'department_id' => 'required|uuid',
            'position_id' => 'required|uuid',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'hire_date' => 'required|date',
            'employment_type' => 'required|in:full_time,part_time,contract,temporary',
            'basic_salary' => 'required|numeric|min:0',
        ]);

        $employee = $this->employeeService->createEmployee($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Employee created successfully',
            'data' => $employee,
        ], 201);
    }

    /**
     * Get single employee
     */
    public function getEmployee(string $id): JsonResponse
    {
        $employee = Employee::with([
            'department',
            'position',
            'manager',
            'leaveBalances.leaveType',
            'salaryHistory'
        ])->findOrFail($id);

        return response()->json($employee);
    }

    /**
     * Update employee
     */
    public function updateEmployee(Request $request, string $id): JsonResponse
    {
        $employee = Employee::findOrFail($id);
        $updated = $this->employeeService->updateEmployee($employee, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Employee updated successfully',
            'data' => $updated,
        ]);
    }

    /**
     * Terminate employee
     */
    public function terminateEmployee(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'termination_date' => 'required|date',
            'termination_reason' => 'required|string',
        ]);

        $employee = Employee::findOrFail($id);
        $terminated = $this->employeeService->terminateEmployee($employee, $request->all());

        return response()->json([
            'success' => true,
            'message' => 'Employee terminated',
            'data' => $terminated,
        ]);
    }

    /**
     * Get organization structure
     */
    public function getOrganizationStructure(Request $request): JsonResponse
    {
        $structure = $this->employeeService->getOrganizationStructure($request->restaurant_id);

        return response()->json($structure);
    }

    /**
     * Get employee statistics
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $stats = $this->employeeService->getEmployeeStatistics($request->restaurant_id);

        return response()->json($stats);
    }

    /**
     * Get all departments
     */
    public function getDepartments(Request $request): JsonResponse
    {
        $departments = Department::with('manager')
            ->where('restaurant_id', $request->restaurant_id)
            ->orderBy('sort_order')
            ->get();

        return response()->json($departments);
    }

    /**
     * Create department
     */
    public function createDepartment(Request $request): JsonResponse
    {
        $request->validate([
            'restaurant_id' => 'required|uuid',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:departments',
        ]);

        $department = Department::create([
            'tenant_id' => tenant('id'),
            'restaurant_id' => $request->restaurant_id,
            'parent_department_id' => $request->parent_department_id,
            'name' => $request->name,
            'name_en' => $request->name_en,
            'description' => $request->description,
            'code' => $request->code,
            'manager_id' => $request->manager_id,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Department created successfully',
            'data' => $department,
        ], 201);
    }
}
