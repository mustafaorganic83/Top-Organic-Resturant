<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Salary;
use App\Services\PayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryController extends Controller
{
    public function __construct(protected PayrollService $payroll) {}

    public function index(Request $request): JsonResponse
    {
        $query = Salary::with(['employee:id,name,position,branch_id', 'payer:id,name']);

        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->whereHas('employee', fn($q) => $q->where('restaurant_id', $user->restaurant_id));
        }
        if ($request->filled('year')) {
            $query->where('period_year', $request->integer('year'));
        }
        if ($request->filled('month')) {
            $query->where('period_month', $request->integer('month'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        return response()->json($query->orderByDesc('period_year')
            ->orderByDesc('period_month')->paginate($request->integer('per_page', 50)));
    }

    public function generate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'bonuses' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        $employee = Employee::findOrFail($data['employee_id']);
        $this->authorize($request, $employee);

        $salary = $this->payroll->generate($employee, $data['year'], $data['month'], [
            'bonuses' => $data['bonuses'] ?? 0,
            'deductions' => $data['deductions'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json($salary->fresh('employee:id,name'), 201);
    }

    public function generateBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $user = $request->user();
        $query = Employee::where('status', Employee::STATUS_ACTIVE);
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->where('restaurant_id', $user->restaurant_id);
        }
        if (!empty($data['branch_id'])) {
            $query->where('branch_id', $data['branch_id']);
        }

        $generated = [];
        foreach ($query->get() as $employee) {
            $generated[] = $this->payroll->generate($employee, $data['year'], $data['month'])->id;
        }
        return response()->json(['generated' => count($generated), 'ids' => $generated], 201);
    }

    public function approve(Request $request, Salary $salary): JsonResponse
    {
        $this->authorize($request, $salary->employee);
        abort_if($salary->status !== Salary::STATUS_DRAFT, 422, 'الراتب ليس في وضع المسودة');
        $salary->update(['status' => Salary::STATUS_APPROVED]);
        return response()->json($salary->fresh());
    }

    public function markPaid(Request $request, Salary $salary): JsonResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,bank_transfer,wallet'],
        ]);
        $this->authorize($request, $salary->employee);
        abort_if($salary->status === Salary::STATUS_PAID, 422, 'تم الدفع مسبقاً');

        $salary = $this->payroll->markPaid($salary, $request->user()->id, $data['payment_method']);
        return response()->json($salary);
    }

    public function destroy(Request $request, Salary $salary): JsonResponse
    {
        $this->authorize($request, $salary->employee);
        abort_if($salary->status === Salary::STATUS_PAID, 422, 'لا يمكن حذف راتب مدفوع');
        $salary->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    private function authorize(Request $request, Employee $employee): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $employee->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
