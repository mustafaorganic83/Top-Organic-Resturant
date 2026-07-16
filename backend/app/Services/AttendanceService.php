<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GeoFenceLocation;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AttendanceService
{
    /**
     * Check in employee
     */
    public function checkIn(array $data): Attendance
    {
        $employee = Employee::findOrFail($data['employee_id']);
        $today = Carbon::parse($data['check_in_time'] ?? now())->toDateString();

        // Check if already checked in
        $existing = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $today)
            ->first();

        if ($existing && $existing->actual_check_in) {
            throw new \Exception('Already checked in today');
        }

        // Validate GPS location if provided
        $locationValid = null;
        $distanceMeters = null;
        if (!empty($data['latitude']) && !empty($data['longitude'])) {
            [$locationValid, $distanceMeters] = $this->validateGPSLocation(
                $data['latitude'],
                $data['longitude'],
                $data['restaurant_id']
            );
        }

        // Upload check-in photo if provided
        $photoUrl = null;
        if (!empty($data['photo'])) {
            $photoUrl = $this->uploadAttendancePhoto($data['photo'], 'check_in');
        }

        $checkInTime = Carbon::parse($data['check_in_time'] ?? now());
        $scheduledCheckIn = $employee->work_start_time 
            ? Carbon::parse($today . ' ' . $employee->work_start_time)
            : null;

        // Calculate late minutes
        $lateMinutes = 0;
        $isLate = false;
        if ($scheduledCheckIn) {
            $diff = $checkInTime->diffInMinutes($scheduledCheckIn, false);
            if ($diff < 0) { // Arrived after scheduled time
                $lateMinutes = abs($diff);
                $isLate = $lateMinutes > 15; // Grace period
            }
        }

        if ($existing) {
            $existing->update([
                'actual_check_in' => $checkInTime,
                'check_in_latitude' => $data['latitude'] ?? null,
                'check_in_longitude' => $data['longitude'] ?? null,
                'check_in_photo_url' => $photoUrl,
                'check_in_device_id' => $data['device_id'] ?? null,
                'check_in_ip_address' => $data['ip_address'] ?? request()->ip(),
                'check_in_notes' => $data['notes'] ?? null,
                'check_in_location_valid' => $locationValid,
                'check_in_distance_meters' => $distanceMeters,
                'late_minutes' => $lateMinutes,
                'is_late' => $isLate,
            ]);
            return $existing;
        }

        return Attendance::create([
            'tenant_id' => tenant('id'),
            'restaurant_id' => $data['restaurant_id'],
            'branch_id' => $data['branch_id'] ?? null,
            'employee_id' => $employee->id,
            'attendance_date' => $today,
            'scheduled_check_in' => $employee->work_start_time,
            'actual_check_in' => $checkInTime,
            'scheduled_check_out' => $employee->work_end_time,
            'check_in_latitude' => $data['latitude'] ?? null,
            'check_in_longitude' => $data['longitude'] ?? null,
            'check_in_photo_url' => $photoUrl,
            'check_in_device_id' => $data['device_id'] ?? null,
            'check_in_ip_address' => $data['ip_address'] ?? request()->ip(),
            'check_in_notes' => $data['notes'] ?? null,
            'check_in_location_valid' => $locationValid,
            'check_in_distance_meters' => $distanceMeters,
            'late_minutes' => $lateMinutes,
            'is_late' => $isLate,
            'status' => 'pending',
        ]);
    }

    /**
     * Check out employee
     */
    public function checkOut(array $data): Attendance
    {
        $employee = Employee::findOrFail($data['employee_id']);
        $today = Carbon::parse($data['check_out_time'] ?? now())->toDateString();

        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $today)
            ->firstOrFail();

        if (!$attendance->actual_check_in) {
            throw new \Exception('Cannot check out without checking in first');
        }

        if ($attendance->actual_check_out) {
            throw new \Exception('Already checked out today');
        }

        // Validate GPS location
        $locationValid = null;
        $distanceMeters = null;
        if (!empty($data['latitude']) && !empty($data['longitude'])) {
            [$locationValid, $distanceMeters] = $this->validateGPSLocation(
                $data['latitude'],
                $data['longitude'],
                $data['restaurant_id']
            );
        }

        // Upload check-out photo
        $photoUrl = null;
        if (!empty($data['photo'])) {
            $photoUrl = $this->uploadAttendancePhoto($data['photo'], 'check_out');
        }

        $checkOutTime = Carbon::parse($data['check_out_time'] ?? now());
        $scheduledCheckOut = $attendance->scheduled_check_out
            ? Carbon::parse($attendance->attendance_date . ' ' . $attendance->scheduled_check_out)
            : null;

        // Calculate early departure
        $earlyDepartureMinutes = 0;
        $isEarlyDeparture = false;
        if ($scheduledCheckOut && $checkOutTime->lt($scheduledCheckOut)) {
            $earlyDepartureMinutes = $checkOutTime->diffInMinutes($scheduledCheckOut);
            $isEarlyDeparture = $earlyDepartureMinutes > 15;
        }

        // Calculate actual minutes worked
        $actualMinutes = Carbon::parse($attendance->actual_check_in)->diffInMinutes($checkOutTime);
        $actualMinutes -= $attendance->total_break_minutes; // Subtract breaks

        // Calculate overtime
        $scheduledMinutes = $attendance->scheduled_minutes ?? ($employee->weekly_hours / 6 * 60); // Daily hours
        $overtimeMinutes = max(0, $actualMinutes - $scheduledMinutes);

        $attendance->update([
            'actual_check_out' => $checkOutTime,
            'check_out_latitude' => $data['latitude'] ?? null,
            'check_out_longitude' => $data['longitude'] ?? null,
            'check_out_photo_url' => $photoUrl,
            'check_out_device_id' => $data['device_id'] ?? null,
            'check_out_ip_address' => $data['ip_address'] ?? request()->ip(),
            'check_out_notes' => $data['notes'] ?? null,
            'check_out_location_valid' => $locationValid,
            'check_out_distance_meters' => $distanceMeters,
            'actual_minutes' => $actualMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'early_departure_minutes' => $earlyDepartureMinutes,
            'is_early_departure' => $isEarlyDeparture,
            'is_overtime' => $overtimeMinutes > 0,
            'status' => 'auto_approved', // Auto-approve if within acceptable range
        ]);

        return $attendance;
    }

    /**
     * Validate GPS location against geo-fence
     */
    protected function validateGPSLocation(float $latitude, float $longitude, string $restaurantId): array
    {
        $geoFence = GeoFenceLocation::where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->first();

        if (!$geoFence) {
            return [null, null]; // No geo-fence configured
        }

        $distance = $this->calculateDistance(
            $latitude,
            $longitude,
            $geoFence->latitude,
            $geoFence->longitude
        );

        $isValid = $distance <= $geoFence->radius_meters;

        return [$isValid, round($distance)];
    }

    /**
     * Calculate distance between two GPS coordinates (Haversine formula)
     */
    protected function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // meters

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Upload attendance photo
     */
    protected function uploadAttendancePhoto($photo, string $type): string
    {
        $path = $photo->store("attendance/{$type}/" . date('Y-m'), 'public');
        return $path;
    }

    /**
     * Start break
     */
    public function startBreak(string $attendanceId): Attendance
    {
        $attendance = Attendance::findOrFail($attendanceId);

        if ($attendance->break_start) {
            throw new \Exception('Break already started');
        }

        $attendance->update(['break_start' => now()]);
        return $attendance;
    }

    /**
     * End break
     */
    public function endBreak(string $attendanceId): Attendance
    {
        $attendance = Attendance::findOrFail($attendanceId);

        if (!$attendance->break_start) {
            throw new \Exception('Break not started');
        }

        if ($attendance->break_end) {
            throw new \Exception('Break already ended');
        }

        $breakMinutes = Carbon::parse($attendance->break_start)->diffInMinutes(now());
        
        $attendance->update([
            'break_end' => now(),
            'total_break_minutes' => $attendance->total_break_minutes + $breakMinutes,
        ]);

        return $attendance;
    }

    /**
     * Get attendance report
     */
    public function getAttendanceReport(array $filters): array
    {
        $query = Attendance::with('employee');

        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['restaurant_id'])) {
            $query->where('restaurant_id', $filters['restaurant_id']);
        }

        if (!empty($filters['start_date'])) {
            $query->where('attendance_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('attendance_date', '<=', $filters['end_date']);
        }

        $attendances = $query->orderBy('attendance_date', 'desc')->get();

        return [
            'attendances' => $attendances,
            'summary' => [
                'total_days' => $attendances->count(),
                'present_days' => $attendances->whereNotNull('actual_check_in')->count(),
                'late_days' => $attendances->where('is_late', true)->count(),
                'total_late_minutes' => $attendances->sum('late_minutes'),
                'total_overtime_minutes' => $attendances->sum('overtime_minutes'),
                'average_work_hours' => $attendances->avg('actual_minutes') / 60,
            ],
        ];
    }
}
