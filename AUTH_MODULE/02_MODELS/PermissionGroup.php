<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermissionGroup extends Model
{
    use HasFactory, HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'slug',
        'description',
        'icon',
        'sort_order',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($group) {
            if (empty($group->id)) {
                $group->id = \Illuminate\Support\Str::uuid();
            }
        });
    }

    /**
     * Relationships
     */
    public function permissions()
    {
        return $this->hasMany(Permission::class, 'group', 'slug');
    }

    /**
     * Scopes
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Helper methods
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
}
