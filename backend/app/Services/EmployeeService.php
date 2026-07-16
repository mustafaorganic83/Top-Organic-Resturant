<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Department;
use App\Models\JobPosition;
use App\Models\SalaryHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EmployeeService
{
    /**
     * Create employee
     */
    public function createEmployee(array $data): Employee
    {
        return DB::transaction(function () use ($data) {
            // Generate employee code if not provided
            if (empty($data['employee_code'])) {
                $data['employee_code'] = $this->generateEmployeeCode();
            }

            // Upload photo if provided
            if (!empty($data['photo'])) {
                $data['photo_url'] = $this->uploadPhoto($data['photo']);
            }

            $employee = Employee::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'],
                'user_id' => $data['user_id'] ?? null,
                'department_id' => $data['department_id'],
                'position_id' => $data['position_id'],
                'manager_id' => $data['manager_id'] ?? null,
                'employee_code' => $data['employee_code'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'first_name_en' => $data['first_name_en'] ?? null,
                'last_name_en' => $data['last_name_en'] ?? null,
                'national_id' => $data['national_id'] ?? null,
                'passport_number' => $data['passport_number'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'marital_status' => $data['marital_status'] ?? null,
                'nationality' => $data['nationality'] ?? 'IQ',
                'blood_type' => $data['blood_type'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'],
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? 'IQ',
                'hire_date' => $data['hire_date'],
                'probation_end_date' => $data['probation_end_date'] ?? null,
                'contract_start_date' => $data['contract_start_date'] ?? null,
                'contract_end_date' => $data['contract_end_date'] ?? null,
                'employment_type' => $data['employment_type'],
                'employment_status' => 'active',
                'shift_type' => $data['shift_type'] ?? 'regular',
                'work_start_time' => $data['work_start_time'] ?? null,
                'work_end_time' => $data['work_end_time'] ?? null,
                'working_days' => $data['working_days'] ?? [1,2,3,4,5,6], // Sun-Fri
                'weekly_hours' => $data['weekly_hours'] ?? 48,
                'basic_salary' => $data['basic_salary'],
                'salary_currency' => $data['salary_currency'] ?? 'IQD',
                'payment_frequency' => $data['payment_frequency'] ?? 'monthly',
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'housing_allowance' => $data['housing_allowance'] ?? 0,
                'transportation_allowance' => $data['transportation_allowance'] ?? 0,
                'food_allowance' => $data['food_allowance'] ?? 0,
                'annual_leave_days' => $data['annual_leave_days'] ?? 30,
                'sick_leave_days' => $data['sick_leave_days'] ?? 14,
                'photo_url' => $data['photo_url'] ?? null,
                'bio' => $data['bio'] ?? null,
                'skills' => $data['skills'] ?? null,
                'certifications' => $data['certifications'] ?? null,
                'languages' => $data['languages'] ?? null,
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            // Create initial salary history record
            $this->recordSalaryHistory($employee, null, $employee->basic_salary, 'initial_salary', 'Initial salary on hire');

            // Initialize leave balances for the current year
            $this->initializeLeaveBalances($employee);

            return $employee->fresh(['department', 'position', 'manager']);
        });
    }

    /**
     * Update employee
     */
    public function updateEmployee(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data) {
            $oldSalary = $employee->basic_salary;

            // Upload new photo if provided
            if (!empty($data['photo'])) {
                if ($employee->photo_url) {
                    Storage::disk('public')->delete($employee->photo_url);
                }
                $data['photo_url'] = $this->uploadPhoto($data['photo']);
            }

            $employee->update($data);

            // Record salary change if changed
            if (isset($data['basic_salary']) && $data['basic_salary'] != $oldSalary) {
                $this->recordSalaryHistory(
                    $employee,
                    $oldSalary,
                    $data['basic_salary'],
                    $data['salary_change_reason'] ?? 'manual_adjustment',
                    $data['salary_change_notes'] ?? null
                );
            }

            return $employee->fresh(['department', 'position', 'manager']);
        });
    }

    /**
     * Terminate employee
     */
    public function terminateEmployee(Employee $employee, array $data): Employee
    {
        $employee->update([
            'employment_status' => 'terminated',
            'termination_date' => $data['termination_date'],
            'termination_reason' => $data['termination_reason'],
            'is_active' => false,
            'updated_by' => auth()->id(),
        ]);

        return $employee;
    }

    /**
     * Get organization structure
     */
    public function getOrganizationStructure(string $restaurantId): array
    {
        $departments = Department::with(['manager', 'subdepartments'])
            ->where('restaurant_id', $restaurantId)
            ->whereNull('parent_department_id')
            ->orderBy('sort_order')
            ->get();

        return $this->buildDepartmentTree($departments);
    }

    /**
     * Build department tree recursively
     */
    protected function buildDepartmentTree($departments): array
    {
        return $departments->map(function ($dept) {
            return [
                'id' => $dept->id,
                'name' => $dept->name,
                'manager' => $dept->manager ? [
                    'id' => $dept->manager->id,
                    'name' => $dept->manager->first_name . ' ' . $dept->manager->last_name,
                ] : null,
                'employee_count' => $dept->employees()->count(),
                'subdepartments' => $this->buildDepartmentTree($dept->subdepartments),
            ];
        })->toArray();
    }

    /**
     * Record salary history
     */
    protected function recordSalaryHistory(Employee $employee, ?float $oldSalary, float $newSalary, string $reason, ?string $notes): void
    {
        $increaseAmount = $oldSalary ? $newSalary - $oldSalary : 0;
        $increasePercentage = $oldSalary > 0 ? (($newSalary - $oldSalary) / $oldSalary) * 100 : 0;

        SalaryHistory::create([
            'tenant_id' => tenant('id'),
            'employee_id' => $employee->id,
            'effective_date' => now(),
            'old_basic_salary' => $oldSalary,
            'new_basic_salary' => $newSalary,
            'increase_amount' => $increaseAmount,
            'increase_percentage' => $increasePercentage,
            'reason' => $reason,
            'notes' => $notes,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Initialize leave balances
     */
    protected function initializeLeaveBalances(Employee $employee): void
    {
        $leaveTypes = \App\Models\LeaveType::where('tenant_id', tenant('id'))
            ->where('is_active', true)
            ->get();

        $currentYear = now()->year;

        foreach ($leaveTypes as $leaveType) {
            \App\Models\EmployeeLeaveBalance::create([
                'tenant_id' => tenant('id'),
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'year' => $currentYear,
                'allocated_days' => $leaveType->days_per_year ?? 0,
                'used_days' => 0,
                'available_days' => $leaveType->days_per_year ?? 0,
            ]);
        }
    }

    /**
     * Generate employee code
     */
    protected function generateEmployeeCode(): string
    {
        $prefix = 'EMP';
        $year = date('y');
        $lastEmployee = Employee::where('employee_code', 'like', "{$prefix}{$year}%")
            ->orderBy('employee_code', 'desc')
            ->first();

        if ($lastEmployee) {
            $lastNumber = (int) substr($lastEmployee->employee_code, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . $year . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Upload photo
     */
    protected function uploadPhoto($photo): string
    {
        $path = $photo->store('employees/photos', 'public');
        return $path;
    }

    /**
     * Get employee statistics
     */
    public function getEmployeeStatistics(string $restaurantId): array
    {
        return [
            'total_employees' => Employee::where('restaurant_id', $restaurantId)->count(),
            'active_employees' => Employee::where('restaurant_id', $restaurantId)->where('is_active', true)->count(),
            'on_leave' => Employee::where('restaurant_id', $restaurantId)->where('employment_status', 'on_leave')->count(),
            'by_department' => Employee::where('restaurant_id', $restaurantId)
                ->select('department_id', DB::raw('count(*) as count'))
                ->groupBy('department_id')
                ->with('department:id,name')
                ->get(),
            'by_employment_type' => Employee::where('restaurant_id', $restaurantId)
                ->select('employment_type', DB::raw('count(*) as count'))
                ->groupBy('employment_type')
                ->get(),
        ];
    }
}
