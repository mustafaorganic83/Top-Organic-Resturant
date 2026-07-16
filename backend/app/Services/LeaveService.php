<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\EmployeeLeaveBalance;
use App\Models\Holiday;
use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class LeaveService
{
    /**
     * Create leave request
     */
    public function createLeaveRequest(array $data): LeaveRequest
    {
        return DB::transaction(function () use ($data) {
            $employee = Employee::findOrFail($data['employee_id']);
            
            // Calculate working days
            $workingDays = $this->calculateWorkingDays(
                $data['start_date'],
                $data['end_date'],
                $employee->working_days
            );

            // Check if employee has sufficient balance
            $balance = EmployeeLeaveBalance::where('employee_id', $employee->id)
                ->where('leave_type_id', $data['leave_type_id'])
                ->where('year', now()->year)
                ->first();

            if (!$balance || $balance->available_days < $workingDays) {
                throw new \Exception('Insufficient leave balance');
            }

            // Upload document if provided
            $documentUrl = null;
            if (!empty($data['document'])) {
                $documentUrl = $data['document']->store('leave-documents', 'public');
            }

            $leaveRequest = LeaveRequest::create([
                'tenant_id' => tenant('id'),
                'employee_id' => $employee->id,
                'leave_type_id' => $data['leave_type_id'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'total_days' => Carbon::parse($data['start_date'])->diffInDays($data['end_date']) + 1,
                'working_days' => $workingDays,
                'reason' => $data['reason'],
                'contact_during_leave' => $data['contact_during_leave'] ?? null,
                'document_url' => $documentUrl,
                'delegate_to' => $data['delegate_to'] ?? null,
                'delegation_notes' => $data['delegation_notes'] ?? null,
                'status' => 'pending',
                'created_by' => auth()->id(),
            ]);

            // Update balance (pending)
            $balance->increment('pending_days', $workingDays);
            $balance->decrement('available_days', $workingDays);

            return $leaveRequest->fresh('leaveType');
        });
    }

    /**
     * Approve leave request
     */
    public function approveLeaveRequest(LeaveRequest $leaveRequest, ?string $notes = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $notes) {
            $leaveRequest->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            // Update balance
            $balance = EmployeeLeaveBalance::where('employee_id', $leaveRequest->employee_id)
                ->where('leave_type_id', $leaveRequest->leave_type_id')
                ->where('year', now()->year)
                ->first();

            if ($balance) {
                $balance->decrement('pending_days', $leaveRequest->working_days);
                $balance->increment('used_days', $leaveRequest->working_days);
            }

            return $leaveRequest;
        });
    }

    /**
     * Reject leave request
     */
    public function rejectLeaveRequest(LeaveRequest $leaveRequest, ?string $notes = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $notes) {
            $leaveRequest->update([
                'status' => 'rejected',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            // Restore balance
            $balance = EmployeeLeaveBalance::where('employee_id', $leaveRequest->employee_id)
                ->where('leave_type_id', $leaveRequest->leave_type_id)
                ->where('year', now()->year)
                ->first();

            if ($balance) {
                $balance->decrement('pending_days', $leaveRequest->working_days);
                $balance->increment('available_days', $leaveRequest->working_days);
            }

            return $leaveRequest;
        });
    }

    /**
     * Calculate working days between two dates
     */
    public function calculateWorkingDays(string $startDate, string $endDate, array $workingDays = [1,2,3,4,5,6]): float
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $period = CarbonPeriod::create($start, $end);
        
        $workingDaysCount = 0;
        $holidays = $this->getHolidays($start, $end);

        foreach ($period as $date) {
            // Check if it's a working day (0=Sunday, 6=Saturday)
            if (in_array($date->dayOfWeek, $workingDays)) {
                // Check if it's not a holiday
                if (!in_array($date->toDateString(), $holidays)) {
                    $workingDaysCount++;
                }
            }
        }

        return $workingDaysCount;
    }

    /**
     * Get holidays between dates
     */
    protected function getHolidays(Carbon $start, Carbon $end): array
    {
        return Holiday::where('tenant_id', tenant('id'))
            ->whereBetween('date', [$start, $end])
            ->pluck('date')
            ->map(fn($date) => Carbon::parse($date)->toDateString())
            ->toArray();
    }

    /**
     * Get employee leave balance
     */
    public function getEmployeeLeaveBalance(string $employeeId, ?int $year = null): array
    {
        $year = $year ?? now()->year;

        $balances = EmployeeLeaveBalance::with('leaveType')
            ->where('employee_id', $employeeId)
            ->where('year', $year)
            ->get();

        return $balances->map(function ($balance) {
            return [
                'leave_type' => $balance->leaveType->name,
                'leave_type_code' => $balance->leaveType->code,
                'allocated_days' => $balance->allocated_days,
                'used_days' => $balance->used_days,
                'pending_days' => $balance->pending_days,
                'available_days' => $balance->available_days,
                'carried_forward_days' => $balance->carried_forward_days,
            ];
        })->toArray();
    }

    /**
     * Get leave history for employee
     */
    public function getLeaveHistory(string $employeeId, ?int $year = null): array
    {
        $query = LeaveRequest::with('leaveType')
            ->where('employee_id', $employeeId);

        if ($year) {
            $query->whereYear('start_date', $year);
        }

        return $query->orderBy('start_date', 'desc')->get()->toArray();
    }

    /**
     * Year-end leave balance carry forward
     */
    public function carryForwardLeaveBalances(int $fromYear): void
    {
        $balances = EmployeeLeaveBalance::with('leaveType')
            ->where('year', $fromYear)
            ->get();

        DB::transaction(function () use ($balances, $fromYear) {
            foreach ($balances as $balance) {
                if (!$balance->leaveType->can_carry_forward) {
                    continue;
                }

                $carryForwardDays = min(
                    $balance->available_days,
                    $balance->leaveType->max_carry_forward_days ?? $balance->available_days
                );

                if ($carryForwardDays > 0) {
                    // Create or update next year's balance
                    $nextYearBalance = EmployeeLeaveBalance::firstOrCreate(
                        [
                            'tenant_id' => $balance->tenant_id,
                            'employee_id' => $balance->employee_id,
                            'leave_type_id' => $balance->leave_type_id,
                            'year' => $fromYear + 1,
                        ],
                        [
                            'allocated_days' => $balance->leaveType->days_per_year ?? 0,
                            'used_days' => 0,
                            'available_days' => $balance->leaveType->days_per_year ?? 0,
                            'carried_forward_days' => 0,
                        ]
                    );

                    $nextYearBalance->increment('carried_forward_days', $carryForwardDays);
                    $nextYearBalance->increment('available_days', $carryForwardDays);
                }

                // Mark expired days in current year
                $expiredDays = $balance->available_days - $carryForwardDays;
                if ($expiredDays > 0) {
                    $balance->update(['expired_days' => $expiredDays]);
                }
            }
        });
    }
}
