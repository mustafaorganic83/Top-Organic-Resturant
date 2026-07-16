<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PayrollRun;
use App\Models\EmployeePayroll;
use App\Services\HRPayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(
        protected HRPayrollService $payrollService
    ) {}

    /**
     * Get payroll runs
     */
    public function getPayrollRuns(Request $request): JsonResponse
    {
        $query = PayrollRun::where('tenant_id', tenant('id'));

        if ($request->year) {
            $query->where('year', $request->year);
        }

        if ($request->month) {
            $query->where('month', $request->month);
        }

        $runs = $query->orderBy('created_at', 'desc')->paginate($request->per_page ?? 20);

        return response()->json($runs);
    }

    /**
     * Create payroll run
     */
    public function createPayrollRun(Request $request): JsonResponse
    {
        $request->validate([
            'year' => 'required|integer',
            'month' => 'required|integer|min:1|max:12',
            'period_start' => 'required|date',
            'period_end' => 'required|date',
            'payment_date' => 'required|date',
        ]);

        $payrollRun = $this->payrollService->createPayrollRun($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Payroll run created',
            'data' => $payrollRun,
        ], 201);
    }

    /**
     * Calculate payroll
     */
    public function calculatePayroll(string $id): JsonResponse
    {
        $payrollRun = PayrollRun::findOrFail($id);
        $calculated = $this->payrollService->calculatePayroll($payrollRun);

        return response()->json([
            'success' => true,
            'message' => 'Payroll calculated successfully',
            'data' => $calculated,
        ]);
    }

    /**
     * Get employee payrolls
     */
    public function getEmployeePayrolls(string $payrollRunId): JsonResponse
    {
        $payrolls = EmployeePayroll::with('employee')
            ->where('payroll_run_id', $payrollRunId)
            ->get();

        return response()->json($payrolls);
    }

    /**
     * Get employee salary slip
     */
    public function getSalarySlip(string $id): JsonResponse
    {
        $payroll = EmployeePayroll::with(['employee', 'payrollRun', 'details'])
            ->findOrFail($id);

        return response()->json($payroll);
    }

    /**
     * Approve payroll
     */
    public function approvePayroll(string $id): JsonResponse
    {
        $payrollRun = PayrollRun::findOrFail($id);
        $payrollRun->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payroll approved',
            'data' => $payrollRun,
        ]);
    }

    /**
     * Mark as paid
     */
    public function markAsPaid(string $id): JsonResponse
    {
        $payrollRun = PayrollRun::findOrFail($id);
        $payrollRun->update([
            'status' => 'paid',
            'paid_by' => auth()->id(),
            'paid_at' => now(),
        ]);

        // Update individual payrolls
        EmployeePayroll::where('payroll_run_id', $id)
            ->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Payroll marked as paid',
            'data' => $payrollRun,
        ]);
    }
}
