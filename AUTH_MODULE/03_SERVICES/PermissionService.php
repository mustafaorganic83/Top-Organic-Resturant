<?php

namespace App\Services\Auth;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\PermissionGroup;
use Illuminate\Support\Collection;

class PermissionService
{
    /**
     * Check if user has permission
     */
    public function userHasPermission(User $user, string $permission): bool
    {
        return $user->hasPermission($permission);
    }

    /**
     * Grant permission to user
     */
    public function grantPermissionToUser(User $user, string $permissionSlug, array $options = []): bool
    {
        $permission = Permission::where('slug', $permissionSlug)->first();

        if (!$permission) {
            return false;
        }

        $user->directPermissions()->syncWithoutDetaching([
            $permission->id => [
                'granted' => true,
                'reason' => $options['reason'] ?? null,
                'expires_at' => $options['expires_at'] ?? null,
                'granted_by' => $options['granted_by'] ?? null,
            ]
        ]);

        return true;
    }

    /**
     * Revoke permission from user
     */
    public function revokePermissionFromUser(User $user, string $permissionSlug): bool
    {
        $permission = Permission::where('slug', $permissionSlug)->first();

        if (!$permission) {
            return false;
        }

        $user->directPermissions()->detach($permission->id);
        return true;
    }

    /**
     * Deny permission for user (explicit deny)
     */
    public function denyPermissionForUser(User $user, string $permissionSlug, array $options = []): bool
    {
        $permission = Permission::where('slug', $permissionSlug)->first();

        if (!$permission) {
            return false;
        }

        $user->directPermissions()->syncWithoutDetaching([
            $permission->id => [
                'granted' => false, // Explicit deny
                'reason' => $options['reason'] ?? null,
                'expires_at' => $options['expires_at'] ?? null,
                'granted_by' => $options['granted_by'] ?? null,
            ]
        ]);

        return true;
    }

    /**
     * Get user permissions (from role + direct)
     */
    public function getUserPermissions(User $user): Collection
    {
        $rolePermissions = collect([]);
        
        if ($user->roleModel) {
            $rolePermissions = $user->roleModel->permissions;
        }

        $directPermissions = $user->directPermissions()
            ->wherePivot('granted', true)
            ->where(function($q) {
                $q->whereNull('user_permissions.expires_at')
                  ->orWhere('user_permissions.expires_at', '>', now());
            })
            ->get();

        return $rolePermissions->merge($directPermissions)->unique('id');
    }

    /**
     * Get role permissions
     */
    public function getRolePermissions(Role $role): Collection
    {
        return $role->permissions;
    }

    /**
     * Assign permissions to role
     */
    public function assignPermissionsToRole(Role $role, array $permissionSlugs): bool
    {
        $role->syncPermissions(...$permissionSlugs);
        return true;
    }

    /**
     * Get all permissions grouped
     */
    public function getPermissionsGrouped(): Collection
    {
        return Permission::with('permissionGroup')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group');
    }

    /**
     * Get permission groups with permissions
     */
    public function getPermissionGroupsWithPermissions(): Collection
    {
        return PermissionGroup::with('permissions')
            ->ordered()
            ->get();
    }

    /**
     * Create permission
     */
    public function createPermission(array $data): Permission
    {
        return Permission::create($data);
    }

    /**
     * Create CRUD permissions for module
     */
    public function createCrudPermissions(string $module, ?string $group = null): array
    {
        return Permission::createCrudPermissions($module, $group);
    }

    /**
     * Sync role permissions
     */
    public function syncRolePermissions(Role $role, array $permissionIds): void
    {
        $role->permissions()->sync($permissionIds);
    }

    /**
     * Check if role has permission
     */
    public function roleHasPermission(Role $role, string $permission): bool
    {
        return $role->hasPermission($permission);
    }

    /**
     * Get user permission slugs as array
     */
    public function getUserPermissionSlugs(User $user): array
    {
        return $this->getUserPermissions($user)
            ->pluck('slug')
            ->toArray();
    }
}
