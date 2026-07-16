<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'name',
        'slug',
        'module',
        'action',
        'description',
        'description_ar',
        'description_en',
        'group',
        'sort_order',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($permission) {
            if (empty($permission->id)) {
                $permission->id = \Illuminate\Support\Str::uuid();
            }
        });
    }

    /**
     * Relationships
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permissions')
            ->withTimestamps();
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_permissions')
            ->withPivot(['granted', 'reason', 'expires_at', 'granted_by'])
            ->withTimestamps();
    }

    public function permissionGroup()
    {
        return $this->belongsTo(PermissionGroup::class, 'group', 'slug');
    }

    /**
     * Scopes
     */
    public function scopeByModule($query, string $module)
    {
        return $query->where('module', $module);
    }

    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    /**
     * Helper methods
     */
    public function getLocalizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        
        if ($locale === 'ar' && $this->description_ar) {
            return $this->description_ar;
        }
        
        if ($locale === 'en' && $this->description_en) {
            return $this->description_en;
        }
        
        return $this->name;
    }

    /**
     * Static helpers
     */
    public static function createPermission(string $module, string $action, array $data = []): self
    {
        $slug = "{$module}.{$action}";
        
        return static::create(array_merge([
            'name' => ucfirst($action) . ' ' . ucfirst($module),
            'slug' => $slug,
            'module' => $module,
            'action' => $action,
            'is_system' => true,
        ], $data));
    }

    public static function createCrudPermissions(string $module, ?string $group = null): array
    {
        $actions = ['create', 'read', 'update', 'delete'];
        $permissions = [];

        foreach ($actions as $action) {
            $permissions[] = static::createPermission($module, $action, [
                'group' => $group ?? $module,
            ]);
        }

        return $permissions;
    }
}
