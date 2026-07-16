<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Salary;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function generate(Employee $employee, int $year, int $month, array $overrides = []): Salary
    {
        return DB::transaction(function () use ($employee, $year, $month, $overrides) {
            $period = Carbon::create($year, $month, 1);
            $start = $period->copy()->startOfMonth();
            $end = $period->copy()->endOfMonth();
            $workingDays = $end->day;

            $attendances = Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->get();

            $absentDays = $attendances->where('status', Attendance::STATUS_ABSENT)->count();
            $overtimeMinutes = $attendances->sum('overtime_minutes');
            $overtimeHours = round($overtimeMinutes / 60, 2);

            $baseSalary = (float) ($overrides['base_salary'] ?? $employee->base_salary);
            $dailyRate = $workingDays > 0 ? $baseSalary / $workingDays : 0;
            $hourlyRate = $dailyRate / 8;
            $overtimeAmount = round($overtimeHours * $hourlyRate * 1.5, 2);
            $absenceDeduction = round($absentDays * $dailyRate, 2);

            $bonuses = (float) ($overrides['bonuses'] ?? 0);
            $deductions = (float) ($overrides['deductions'] ?? 0);

            $total = round(
                $baseSalary + $overtimeAmount + $bonuses - $deductions - $absenceDeduction,
                2
            );

            return Salary::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period_year' => $year,
                    'period_month' => $month,
                ],
                [
                    'base_salary' => $baseSalary,
                    'overtime_hours' => $overtimeHours,
                    'overtime_amount' => $overtimeAmount,
                    'bonuses' => $bonuses,
                    'deductions' => $deductions,
                    'absent_days' => $absentDays,
                    'absence_deduction' => $absenceDeduction,
                    'total_amount' => max(0, $total),
                    'status' => Salary::STATUS_DRAFT,
                    'notes' => $overrides['notes'] ?? null,
                ]
            );
        });
    }

    public function markPaid(Salary $salary, ?int $userId, ?string $method = null): Salary
    {
        $salary->update([
            'status' => Salary::STATUS_PAID,
            'paid_at' => now(),
            'paid_by' => $userId,
            'payment_method' => $method ?? $salary->payment_method,
        ]);
        return $salary->fresh();
    }
}
