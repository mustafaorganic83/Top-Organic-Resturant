<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $query = Attendance::with(['employee:id,name,position,branch_id', 'shift:id,name,start_time,end_time']);

        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->whereHas('employee', fn($q) => $q->where('restaurant_id', $user->restaurant_id));
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->integer('branch_id'));
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }
        if ($request->filled('from')) {
            $query->whereDate('date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('date', '<=', $request->date('to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return response()->json($query->orderByDesc('date')->paginate($request->integer('per_page', 50)));
    }

    public function checkIn(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'notes' => ['nullable', 'string'],
        ]);
        $employee = Employee::findOrFail($data['employee_id']);
        $this->authorize($request, $employee);

        $date = now()->toDateString();
        $existing = Attendance::where('employee_id', $employee->id)->where('date', $date)->first();
        abort_if($existing && $existing->check_in_at, 422, 'تم تسجيل الحضور مسبقاً اليوم');

        $assignment = EmployeeShift::with('shift')->where('employee_id', $employee->id)
            ->where('date', $date)->first();
        $shift = $assignment?->shift;

        $lateMinutes = 0;
        $status = Attendance::STATUS_PRESENT;
        if ($shift) {
            $scheduledStart = Carbon::parse($date.' '.$shift->start_time);
            if (now()->gt($scheduledStart)) {
                $lateMinutes = (int) now()->diffInMinutes($scheduledStart, true);
                if ($lateMinutes > 10) {
                    $status = Attendance::STATUS_LATE;
                }
            }
        }

        $attendance = Attendance::updateOrCreate(
            ['employee_id' => $employee->id, 'date' => $date],
            [
                'branch_id' => $employee->branch_id,
                'shift_id' => $shift?->id,
                'check_in_at' => now(),
                'status' => $status,
                'late_minutes' => $lateMinutes,
                'notes' => $data['notes'] ?? null,
            ]
        );

        return response()->json($attendance->fresh('employee:id,name'), 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'notes' => ['nullable', 'string'],
        ]);
        $employee = Employee::findOrFail($data['employee_id']);
        $this->authorize($request, $employee);

        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('date', now()->toDateString())->first();
        abort_unless($attendance && $attendance->check_in_at, 422, 'لا يوجد سجل حضور لليوم');
        abort_if($attendance->check_out_at, 422, 'تم تسجيل الانصراف مسبقاً');

        $overtime = 0;
        if ($attendance->shift_id) {
            $shift = Shift::find($attendance->shift_id);
            if ($shift) {
                $scheduledEnd = Carbon::parse($attendance->date->toDateString().' '.$shift->end_time);
                if (now()->gt($scheduledEnd)) {
                    $overtime = (int) now()->diffInMinutes($scheduledEnd, true);
                }
            }
        }

        $attendance->update([
            'check_out_at' => now(),
            'overtime_minutes' => $overtime,
            'notes' => $data['notes'] ?? $attendance->notes,
        ]);
        return response()->json($attendance->fresh());
    }

    public function summary(Request $request): JsonResponse
    {
        $from = $request->filled('from') ? Carbon::parse($request->input('from')) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->input('to')) : now()->endOfMonth();

        $query = Attendance::whereBetween('date', [$from->toDateString(), $to->toDateString()]);
        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->whereHas('employee', fn($q) => $q->where('restaurant_id', $user->restaurant_id));
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        $records = $query->get();
        return response()->json([
            'present' => $records->where('status', Attendance::STATUS_PRESENT)->count(),
            'late' => $records->where('status', Attendance::STATUS_LATE)->count(),
            'absent' => $records->where('status', Attendance::STATUS_ABSENT)->count(),
            'on_leave' => $records->where('status', Attendance::STATUS_ON_LEAVE)->count(),
            'overtime_hours' => round($records->sum('overtime_minutes') / 60, 2),
            'late_minutes_total' => $records->sum('late_minutes'),
        ]);
    }

    private function authorize(Request $request, Employee $employee): void
    {
        $user = $request->user();
        if (!$user->isSuperAdmin() && $employee->restaurant_id !== $user->restaurant_id) {
            abort(403, 'غير مسموح');
        }
    }
}
