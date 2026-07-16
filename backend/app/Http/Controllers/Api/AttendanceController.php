<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Check in
     */
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'employee_id' => 'required|uuid',
            'restaurant_id' => 'required|uuid',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        try {
            $attendance = $this->attendanceService->checkIn($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Checked in successfully',
                'data' => $attendance,
                'location_valid' => $attendance->check_in_location_valid,
                'distance_meters' => $attendance->check_in_distance_meters,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Check out
     */
    public function checkOut(Request $request): JsonResponse
    {
        $request->validate([
            'employee_id' => 'required|uuid',
            'restaurant_id' => 'required|uuid',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        try {
            $attendance = $this->attendanceService->checkOut($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Checked out successfully',
                'data' => $attendance,
                'total_hours' => round($attendance->actual_minutes / 60, 2),
                'overtime_hours' => round($attendance->overtime_minutes / 60, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get attendance records
     */
    public function getAttendances(Request $request): JsonResponse
    {
        $query = Attendance::with('employee');

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->restaurant_id) {
            $query->where('restaurant_id', $request->restaurant_id);
        }

        if ($request->start_date) {
            $query->where('attendance_date', '>=', $request->start_date);
        }

        if ($request->end_date) {
            $query->where('attendance_date', '<=', $request->end_date);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $attendances = $query->orderBy('attendance_date', 'desc')
                            ->paginate($request->per_page ?? 50);

        return response()->json($attendances);
    }

    /**
     * Get attendance report
     */
    public function getReport(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $report = $this->attendanceService->getAttendanceReport($request->all());

        return response()->json($report);
    }

    /**
     * Start break
     */
    public function startBreak(string $attendanceId): JsonResponse
    {
        try {
            $attendance = $this->attendanceService->startBreak($attendanceId);

            return response()->json([
                'success' => true,
                'message' => 'Break started',
                'data' => $attendance,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * End break
     */
    public function endBreak(string $attendanceId): JsonResponse
    {
        try {
            $attendance = $this->attendanceService->endBreak($attendanceId);

            return response()->json([
                'success' => true,
                'message' => 'Break ended',
                'data' => $attendance,
                'break_minutes' => $attendance->total_break_minutes,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
