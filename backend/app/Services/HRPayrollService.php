<?php

namespace App\Services;

use App\Models\PayrollRun;
use App\Models\EmployeePayroll;
use App\Models\PayrollDetail;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\SalaryAdvance;
use App\Models\EmployeeLoan;
use App\Models\EmployeeBonus;
use App\Models\EmployeePenalty;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HRPayrollService
{
    /**
     * Create payroll run
     */
    public function createPayrollRun(array $data): PayrollRun
    {
        $payrollNumber = $this->generatePayrollNumber($data['year'], $data['month']);

        return PayrollRun::create([
            'tenant_id' => tenant('id'),
            'restaurant_id' => $data['restaurant_id'] ?? null,
            'payroll_number' => $payrollNumber,
            'period_type' => $data['period_type'] ?? 'monthly',
            'year' => $data['year'],
            'month' => $data['month'],
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
            'payment_date' => $data['payment_date'],
            'status' => 'draft',
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Calculate payroll for all employees
     */
    public function calculatePayroll(PayrollRun $payrollRun): PayrollRun
    {
        return DB::transaction(function () use ($payrollRun) {
            $employees = Employee::where('tenant_id', tenant('id'))
                ->where('employment_status', 'active')
                ->when($payrollRun->restaurant_id, fn($q) => $q->where('restaurant_id', $payrollRun->restaurant_id))
                ->get();

            $totals = [
                'total_employees' => 0,
                'total_gross_salary' => 0,
                'total_allowances' => 0,
                'total_bonuses' => 0,
                'total_overtime' => 0,
                'total_deductions' => 0,
                'total_net_salary' => 0,
            ];

            foreach ($employees as $employee) {
                $employeePayroll = $this->calculateEmployeePayroll($employee, $payrollRun);
                
                if ($employeePayroll) {
                    $totals['total_employees']++;
                    $totals['total_gross_salary'] += $employeePayroll->gross_salary;
                    $totals['total_allowances'] += $employeePayroll->total_allowances;
                    $totals['total_bonuses'] += $employeePayroll->total_bonuses;
                    $totals['total_overtime'] += $employeePayroll->total_overtime;
                    $totals['total_deductions'] += $employeePayroll->total_deductions;
                    $totals['total_net_salary'] += $employeePayroll->net_salary;
                }
            }

            $payrollRun->update([
                ...$totals,
                'status' => 'calculated',
                'calculated_by' => auth()->id(),
                'calculated_at' => now(),
            ]);

            return $payrollRun->fresh();
        });
    }

    /**
     * Calculate individual employee payroll
     */
    public function calculateEmployeePayroll(Employee $employee, PayrollRun $payrollRun): EmployeePayroll
    {
        $periodStart = Carbon::parse($payrollRun->period_start);
        $periodEnd = Carbon::parse($payrollRun->period_end);

        // Get attendance
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$periodStart, $periodEnd])
            ->get();

        $workingDays = $this->getWorkingDays($periodStart, $periodEnd, $employee->working_days ?? [1,2,3,4,5,6]);
        $actualDays = $attendances->whereNotNull('actual_check_in')->count();
        $absentDays = $workingDays - $actualDays;

        // Basic calculations
        $dailyRate = $employee->basic_salary / 30;
        $absentDeduction = $absentDays * $dailyRate;

        // Allowances
        $totalAllowances = $employee->housing_allowance + 
                          $employee->transportation_allowance + 
                          $employee->food_allowance;

        // Overtime
        $overtimeMinutes = $attendances->sum('overtime_minutes');
        $overtimeHours = $overtimeMinutes / 60;
        $hourlyRate = $employee->basic_salary / 240; // 240 hours/month
        $overtimeAmount = $overtimeHours * $hourlyRate * 1.5; // 150% rate

        // Bonuses
        $bonuses = EmployeeBonus::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereBetween('effective_date', [$periodStart, $periodEnd])
            ->whereNull('payroll_id')
            ->sum('amount');

        // Gross
        $grossSalary = $employee->basic_salary + $totalAllowances + $overtimeAmount + $bonuses;

        // Deductions
        $deductions = $this->calculateDeductions($employee, $periodStart, $periodEnd, $absentDeduction);

        // Net
        $netSalary = $grossSalary - $deductions['total'];

        return EmployeePayroll::create([
            'tenant_id' => tenant('id'),
            'payroll_run_id' => $payrollRun->id,
            'employee_id' => $employee->id,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'payment_date' => $payrollRun->payment_date,
            'basic_salary' => $employee->basic_salary,
            'working_days' => $workingDays,
            'actual_working_days' => $actualDays,
            'absent_days' => $absentDays,
            'daily_rate' => $dailyRate,
            'total_allowances' => $totalAllowances,
            'regular_overtime_hours' => $overtimeHours,
            'regular_overtime_amount' => $overtimeAmount,
            'total_overtime' => $overtimeAmount,
            'total_bonuses' => $bonuses,
            'gross_salary' => $grossSalary,
            'absent_deduction' => $absentDeduction,
            'advance_deduction' => $deductions['advance'],
            'loan_deduction' => $deductions['loan'],
            'penalty_deduction' => $deductions['penalty'],
            'total_deductions' => $deductions['total'],
            'net_salary' => $netSalary,
            'status' => 'pending',
        ]);
    }

    /**
     * Calculate deductions
     */
    protected function calculateDeductions(Employee $employee, Carbon $start, Carbon $end, float $absentDeduction): array
    {
        $advances = SalaryAdvance::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->sum('monthly_deduction');

        $loans = EmployeeLoan::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->sum('monthly_payment');

        $penalties = EmployeePenalty::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->sum('monthly_deduction');

        return [
            'absent' => $absentDeduction,
            'advance' => $advances,
            'loan' => $loans,
            'penalty' => $penalties,
            'total' => $absentDeduction + $advances + $loans + $penalties,
        ];
    }

    /**
     * Get working days
     */
    protected function getWorkingDays(Carbon $start, Carbon $end, array $workingDays): int
    {
        $count = 0;
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            if (in_array($date->dayOfWeek, $workingDays)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Generate payroll number
     */
    protected function generatePayrollNumber(int $year, int $month): string
    {
        return 'PAY-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad(PayrollRun::count() + 1, 4, '0', STR_PAD_LEFT);
    }
}
