<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Restaurant;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class HrSeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::first();
        if (!$restaurant) return;
        $branch = Branch::where('restaurant_id', $restaurant->id)->first();
        if (!$branch) return;

        $shifts = collect([
            ['name' => 'الوردية الصباحية', 'start_time' => '08:00', 'end_time' => '16:00', 'color' => '#3b82f6'],
            ['name' => 'الوردية المسائية', 'start_time' => '16:00', 'end_time' => '00:00', 'color' => '#f59e0b'],
            ['name' => 'الوردية الليلية', 'start_time' => '00:00', 'end_time' => '08:00', 'color' => '#6366f1'],
        ])->map(fn($s) => Shift::firstOrCreate(
            ['restaurant_id' => $restaurant->id, 'branch_id' => $branch->id, 'name' => $s['name']],
            $s + ['break_minutes' => 30, 'is_active' => true]
        ));

        $positions = [
            ['name' => 'علي حسين', 'position' => 'مدير فرع', 'department' => 'الإدارة', 'salary' => 1500000],
            ['name' => 'محمد كاظم', 'position' => 'كاشير', 'department' => 'المبيعات', 'salary' => 800000],
            ['name' => 'حسن جاسم', 'position' => 'كاشير', 'department' => 'المبيعات', 'salary' => 800000],
            ['name' => 'كريم عبدالله', 'position' => 'شيف رئيسي', 'department' => 'المطبخ', 'salary' => 1300000],
            ['name' => 'أحمد رحيم', 'position' => 'مساعد طباخ', 'department' => 'المطبخ', 'salary' => 700000],
            ['name' => 'يوسف فاضل', 'position' => 'مساعد طباخ', 'department' => 'المطبخ', 'salary' => 700000],
            ['name' => 'زينب محمد', 'position' => 'نادلة', 'department' => 'الخدمة', 'salary' => 600000],
            ['name' => 'فاطمة علي', 'position' => 'نادلة', 'department' => 'الخدمة', 'salary' => 600000],
            ['name' => 'سعد قاسم', 'position' => 'نادل', 'department' => 'الخدمة', 'salary' => 600000],
            ['name' => 'رضا عبدالأمير', 'position' => 'سائق توصيل', 'department' => 'التوصيل', 'salary' => 750000],
            ['name' => 'مصطفى صالح', 'position' => 'سائق توصيل', 'department' => 'التوصيل', 'salary' => 750000],
            ['name' => 'نور الدين', 'position' => 'محاسب', 'department' => 'المالية', 'salary' => 1100000],
        ];

        $employees = collect($positions)->map(function ($e, $i) use ($restaurant, $branch) {
            return Employee::firstOrCreate(
                ['restaurant_id' => $restaurant->id, 'employee_code' => 'EMP-'.str_pad((string)($i + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'branch_id' => $branch->id,
                    'name' => $e['name'],
                    'phone' => '+96477'.rand(10000000, 99999999),
                    'national_id' => (string) rand(10000000000, 99999999999),
                    'position' => $e['position'],
                    'department' => $e['department'],
                    'hire_date' => now()->subMonths(rand(2, 36)),
                    'base_salary' => $e['salary'],
                    'salary_type' => 'monthly',
                    'status' => Employee::STATUS_ACTIVE,
                ]
            );
        });

        // جدولة آخر 14 يوم وتسجيل حضور تجريبي
        foreach (range(13, 0) as $offset) {
            $date = Carbon::now()->subDays($offset)->toDateString();
            foreach ($employees as $idx => $employee) {
                $shift = $shifts[$idx % $shifts->count()];
                EmployeeShift::firstOrCreate(
                    ['employee_id' => $employee->id, 'date' => $date],
                    ['shift_id' => $shift->id]
                );

                $roll = rand(1, 100);
                if ($roll <= 80) {
                    $status = Attendance::STATUS_PRESENT;
                    $late = 0;
                } elseif ($roll <= 92) {
                    $status = Attendance::STATUS_LATE;
                    $late = rand(15, 45);
                } elseif ($roll <= 96) {
                    $status = Attendance::STATUS_ON_LEAVE;
                    $late = 0;
                } else {
                    $status = Attendance::STATUS_ABSENT;
                    $late = 0;
                }

                $checkIn = null;
                $checkOut = null;
                $overtime = 0;
                if (in_array($status, [Attendance::STATUS_PRESENT, Attendance::STATUS_LATE])) {
                    $checkIn = Carbon::parse($date.' '.$shift->start_time)->addMinutes($late);
                    $overtime = rand(0, 60);
                    $checkOut = Carbon::parse($date.' '.$shift->end_time)->addMinutes($overtime);
                }

                Attendance::firstOrCreate(
                    ['employee_id' => $employee->id, 'date' => $date],
                    [
                        'branch_id' => $branch->id,
                        'shift_id' => $shift->id,
                        'check_in_at' => $checkIn,
                        'check_out_at' => $checkOut,
                        'status' => $status,
                        'late_minutes' => $late,
                        'overtime_minutes' => $overtime,
                    ]
                );
            }
        }
    }
}
