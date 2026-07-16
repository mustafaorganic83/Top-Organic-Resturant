<?php

namespace Tests;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function seedRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function createRestaurant(array $attrs = []): Restaurant
    {
        return Restaurant::create(array_merge([
            'name' => 'مطعم اختبار',
            'slug' => 'test-restaurant-'.uniqid(),
            'email' => 'test@example.com',
            'phone' => '+9647700000000',
            'address' => 'بغداد',
            'tax_rate' => 15,
            'currency' => 'IQD',
            'currency_symbol' => 'د.ع',
            'timezone' => 'Asia/Baghdad',
            'language' => 'ar',
            'is_active' => true,
            'subscription_plan' => 'basic',
        ], $attrs));
    }

    protected function createBranch(Restaurant $restaurant, array $attrs = []): Branch
    {
        return Branch::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'name' => 'فرع اختبار',
            'code' => 'BR-'.uniqid(),
            'city' => 'بغداد',
            'country' => 'IQ',
            'delivery_fee' => 2000,
            'delivery_radius_km' => 5,
            'is_active' => true,
        ], $attrs));
    }

    protected function createUser(array $attrs = [], ?string $role = null, ?Branch $branch = null): User
    {
        $user = User::create(array_merge([
            'name' => 'مستخدم اختبار',
            'email' => 'user'.uniqid().'@test.com',
            'phone' => '+96477'.rand(10000000, 99999999),
            'password' => 'password',
            'is_active' => true,
        ], $attrs));

        if ($role) {
            setPermissionsTeamId($user->restaurant_id ?? 0);
            $user->syncRoles([$role]);
        }
        if ($branch) {
            $user->branches()->syncWithoutDetaching([$branch->id]);
        }
        return $user;
    }

    protected function createSuperAdmin(): User
    {
        return $this->createUser(['is_super_admin' => true], 'super_admin');
    }

    protected function createMenuItem(Restaurant $restaurant, array $attrs = []): MenuItem
    {
        $category = MenuCategory::firstOrCreate(
            ['restaurant_id' => $restaurant->id, 'name' => 'فئة اختبار'],
            ['sort_order' => 1, 'is_active' => true]
        );
        return MenuItem::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'صنف اختبار',
            'price' => 5000,
            'cost' => 2000,
            'is_available' => true,
        ], $attrs));
    }

    protected function createShift(Restaurant $restaurant, Branch $branch, array $attrs = []): Shift
    {
        return Shift::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch->id,
            'name' => 'وردية اختبار',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'break_minutes' => 30,
            'color' => '#3b82f6',
            'is_active' => true,
        ], $attrs));
    }

    protected function createEmployee(Restaurant $restaurant, Branch $branch, array $attrs = []): Employee
    {
        return Employee::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch->id,
            'employee_code' => 'EMP-'.uniqid(),
            'name' => 'موظف اختبار',
            'phone' => '+96477'.rand(10000000, 99999999),
            'position' => 'كاشير',
            'department' => 'المبيعات',
            'hire_date' => now()->subMonths(6),
            'base_salary' => 800000,
            'salary_type' => 'monthly',
            'status' => Employee::STATUS_ACTIVE,
        ], $attrs));
    }
}
