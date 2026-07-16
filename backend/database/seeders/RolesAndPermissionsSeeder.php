<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        setPermissionsTeamId(null);

        $permissions = [
            'dashboard.view',
            'restaurants.manage', 'restaurants.view',
            'branches.manage', 'branches.view',
            'users.manage', 'users.view',
            'roles.manage',
            'menu.manage', 'menu.view',
            'orders.create', 'orders.view', 'orders.update', 'orders.cancel',
            'pos.access',
            'kitchen.access',
            'tables.manage',
            'customers.manage', 'customers.view',
            'inventory.manage', 'inventory.view',
            'suppliers.manage', 'suppliers.view',
            'purchases.manage',
            'drivers.manage',
            'delivery.manage',
            'hr.manage', 'hr.view', 'hr.attendance.manage', 'hr.payroll.manage',
            'accounting.manage',
            'reports.view',
            'settings.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $roles = [
            'super_admin' => $permissions,
            'restaurant_owner' => array_diff($permissions, ['restaurants.manage']),
            'manager' => [
                'dashboard.view', 'branches.view', 'menu.manage', 'menu.view',
                'orders.create', 'orders.view', 'orders.update', 'orders.cancel',
                'pos.access', 'kitchen.access', 'tables.manage',
                'customers.manage', 'customers.view', 'inventory.view',
                'suppliers.view', 'reports.view',
                'hr.view', 'hr.attendance.manage',
            ],
            'cashier' => [
                'dashboard.view', 'pos.access', 'orders.create',
                'orders.view', 'orders.update', 'tables.manage',
                'customers.view', 'menu.view',
            ],
            'chef' => [
                'kitchen.access', 'orders.view', 'orders.update', 'menu.view',
            ],
            'waiter' => [
                'pos.access', 'orders.create', 'orders.view',
                'orders.update', 'tables.manage', 'menu.view',
            ],
            'driver' => [
                'orders.view', 'orders.update', 'delivery.manage',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($rolePermissions);
        }
    }
}
