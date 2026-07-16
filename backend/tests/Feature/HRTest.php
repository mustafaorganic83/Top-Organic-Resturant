<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Salary;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HRTest extends TestCase
{
    use RefreshDatabase;

    protected function makeTenant(): array
    {
        $this->seedRoles();
        $restaurant = $this->createRestaurant();
        $branch = $this->createBranch($restaurant);
        $owner = $this->createUser(
            ['restaurant_id' => $restaurant->id, 'name' => 'مالك'],
            'restaurant_owner',
            $branch
        );
        return [$restaurant, $branch, $owner];
    }

    public function test_employees_index_requires_authentication(): void
    {
        $this->getJson('/api/hr/employees')->assertStatus(401);
    }

    public function test_employees_index_scopes_to_tenant(): void
    {
        [$r1, $b1, $owner1] = $this->makeTenant();
        $this->createEmployee($r1, $b1, ['name' => 'موظف أ']);

        $r2 = $this->createRestaurant(['slug' => 'other-r-'.uniqid(), 'email' => 'o@e.com']);
        $b2 = $this->createBranch($r2);
        $this->createEmployee($r2, $b2, ['name' => 'موظف ب']);

        Sanctum::actingAs($owner1);
        $resp = $this->getJson('/api/hr/employees');
        $resp->assertOk();
        $this->assertSame(1, $resp->json('total'));
        $this->assertSame('موظف أ', $resp->json('data.0.name'));
    }

    public function test_store_creates_employee_for_tenant(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        Sanctum::actingAs($owner);

        $resp = $this->postJson('/api/hr/employees', [
            'branch_id' => $branch->id,
            'name' => 'موظف جديد',
            'position' => 'كاشير',
            'hire_date' => now()->subMonth()->toDateString(),
            'base_salary' => 900000,
        ]);
        $resp->assertCreated()->assertJsonPath('name', 'موظف جديد');
        $this->assertSame($restaurant->id, $resp->json('restaurant_id'));
        $this->assertSame(Employee::STATUS_ACTIVE, $resp->json('status'));
    }

    public function test_check_in_creates_attendance_record(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $employee = $this->createEmployee($restaurant, $branch);

        Sanctum::actingAs($owner);
        $resp = $this->postJson('/api/hr/attendance/check-in', [
            'employee_id' => $employee->id,
        ]);
        $resp->assertCreated();
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'date' => now()->toDateString(),
            'status' => Attendance::STATUS_PRESENT,
        ]);
    }

    public function test_check_in_twice_returns_validation_error(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $employee = $this->createEmployee($restaurant, $branch);

        Sanctum::actingAs($owner);
        $this->postJson('/api/hr/attendance/check-in', ['employee_id' => $employee->id])
            ->assertCreated();
        $this->postJson('/api/hr/attendance/check-in', ['employee_id' => $employee->id])
            ->assertStatus(422);
    }

    public function test_check_out_requires_prior_check_in(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $employee = $this->createEmployee($restaurant, $branch);

        Sanctum::actingAs($owner);
        $this->postJson('/api/hr/attendance/check-out', ['employee_id' => $employee->id])
            ->assertStatus(422);
    }

    public function test_attendance_summary_aggregates_by_status(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $employee = $this->createEmployee($restaurant, $branch);
        Attendance::create(['employee_id' => $employee->id, 'branch_id' => $branch->id,
            'date' => now()->startOfMonth()->toDateString(), 'status' => Attendance::STATUS_PRESENT,
            'overtime_minutes' => 60, 'late_minutes' => 0]);
        Attendance::create(['employee_id' => $employee->id, 'branch_id' => $branch->id,
            'date' => now()->startOfMonth()->addDay()->toDateString(), 'status' => Attendance::STATUS_LATE,
            'overtime_minutes' => 0, 'late_minutes' => 20]);
        Attendance::create(['employee_id' => $employee->id, 'branch_id' => $branch->id,
            'date' => now()->startOfMonth()->addDays(2)->toDateString(), 'status' => Attendance::STATUS_ABSENT,
            'overtime_minutes' => 0, 'late_minutes' => 0]);

        Sanctum::actingAs($owner);
        $resp = $this->getJson('/api/hr/attendance/summary');
        $resp->assertOk()
            ->assertJsonPath('present', 1)
            ->assertJsonPath('late', 1)
            ->assertJsonPath('absent', 1)
            ->assertJsonPath('overtime_hours', 1)
            ->assertJsonPath('late_minutes_total', 20);
    }

    public function test_payroll_service_generates_salary_with_overtime_and_absence(): void
    {
        [$restaurant, $branch] = $this->makeTenant();
        $employee = $this->createEmployee($restaurant, $branch, ['base_salary' => 800000]);

        Attendance::create(['employee_id' => $employee->id, 'branch_id' => $branch->id,
            'date' => now()->startOfMonth()->toDateString(), 'status' => Attendance::STATUS_ABSENT]);
        Attendance::create(['employee_id' => $employee->id, 'branch_id' => $branch->id,
            'date' => now()->startOfMonth()->addDay()->toDateString(), 'status' => Attendance::STATUS_PRESENT,
            'overtime_minutes' => 120]);

        $salary = app(PayrollService::class)->generate($employee,
            (int) now()->year, (int) now()->month, ['bonuses' => 50000, 'deductions' => 10000]);

        $this->assertSame(1, $salary->absent_days);
        $this->assertEquals(2.0, (float) $salary->overtime_hours);
        $this->assertSame(Salary::STATUS_DRAFT, $salary->status);
        $this->assertGreaterThan(0, (float) $salary->total_amount);
    }

    public function test_salary_generate_endpoint_creates_draft_salary(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $employee = $this->createEmployee($restaurant, $branch);

        Sanctum::actingAs($owner);
        $resp = $this->postJson('/api/hr/salaries/generate', [
            'employee_id' => $employee->id,
            'year' => (int) now()->year, 'month' => (int) now()->month,
            'bonuses' => 0, 'deductions' => 0,
        ]);
        $resp->assertCreated()->assertJsonPath('status', Salary::STATUS_DRAFT);
    }

    public function test_salary_approve_and_pay_lifecycle(): void
    {
        [$restaurant, $branch, $owner] = $this->makeTenant();
        $employee = $this->createEmployee($restaurant, $branch);
        $salary = app(PayrollService::class)->generate($employee,
            (int) now()->year, (int) now()->month);

        Sanctum::actingAs($owner);
        $this->postJson("/api/hr/salaries/{$salary->id}/approve")
            ->assertOk()->assertJsonPath('status', Salary::STATUS_APPROVED);
        $this->postJson("/api/hr/salaries/{$salary->id}/pay", ['payment_method' => 'cash'])
            ->assertOk()->assertJsonPath('status', Salary::STATUS_PAID);
    }
}
