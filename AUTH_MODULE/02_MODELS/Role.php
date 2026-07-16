<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'name_ar',
        'name_en',
        'description',
        'description_ar',
        'description_en',
        'is_system',
        'is_default',
        'level',
        'settings',
        'is_active',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($role) {
            if (empty($role->id)) {
                $role->id = \Illuminate\Support\Str::uuid();
            }
        });
    }

    /**
     * Relationships
     */
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')
            ->withTimestamps();
    }

    public function users()
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSystem($query)
    {
        return $query->where('is_system', true);
    }

    public function scopeCustom($query)
    {
        return $query->where('is_system', false);
    }

    public function scopeByTenant($query, $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Permission methods
     */
    public function hasPermission(string $permission): bool
    {
        return $this->permissions()
            ->where('slug', $permission)
            ->exists();
    }

    public function givePermissionTo(...$permissions)
    {
        $permissionModels = Permission::whereIn('slug', $permissions)->get();
        $this->permissions()->syncWithoutDetaching($permissionModels);
        return $this;
    }

    public function revokePermissionTo(...$permissions)
    {
        $permissionModels = Permission::whereIn('slug', $permissions)->get();
        $this->permissions()->detach($permissionModels);
        return $this;
    }

    public function syncPermissions(...$permissions)
    {
        $permissionModels = Permission::whereIn('slug', $permissions)->get();
        $this->permissions()->sync($permissionModels);
        return $this;
    }

    /**
     * Get localized name
     */
    public function getLocalizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        
        if ($locale === 'ar' && $this->name_ar) {
            return $this->name_ar;
        }
        
        if ($locale === 'en' && $this->name_en) {
            return $this->name_en;
        }
        
        return $this->name;
    }

    public function getLocalizedDescription(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        
        if ($locale === 'ar' && $this->description_ar) {
            return $this->description_ar;
        }
        
        if ($locale === 'en' && $this->description_en) {
            return $this->description_en;
        }
        
        return $this->description;
    }
}
