<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WorkflowTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'name',
        'name_localized',
        'description',
        'module_type',
        'applies_to',
        'is_active',
        'is_default',
        'settings',
        'require_all_approvals',
        'allow_delegation',
        'allow_rejection',
        'require_digital_signature',
        'escalation_hours',
        'notify_via_push',
        'notify_via_email',
        'notify_via_whatsapp',
        'notify_via_sms',
        'created_by',
    ];

    protected $casts = [
        'name_localized' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'require_all_approvals' => 'boolean',
        'allow_delegation' => 'boolean',
        'allow_rejection' => 'boolean',
        'require_digital_signature' => 'boolean',
        'escalation_hours' => 'integer',
        'notify_via_push' => 'boolean',
        'notify_via_email' => 'boolean',
        'notify_via_whatsapp' => 'boolean',
        'notify_via_sms' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(WorkflowLevel::class)->orderBy('level_number');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(WorkflowRule::class);
    }

    public function instances(): HasMany
    {
        return $this->hasMany(WorkflowInstance::class);
    }

    // ============================================
    // SCOPES
    // ============================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByModule($query, string $moduleType)
    {
        return $query->where('module_type', $moduleType);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    public function getLocalizedName(string $locale = 'ar'): string
    {
        return $this->name_localized[$locale] ?? $this->name;
    }

    public function getLevelCount(): int
    {
        return $this->levels()->count();
    }

    public function getActiveInstances(): int
    {
        return $this->instances()
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();
    }

    public function setAsDefault(): bool
    {
        // Remove default from others in same module
        self::where('tenant_id', $this->tenant_id)
            ->where('module_type', $this->module_type)
            ->where('id', '!=', $this->id)
            ->update(['is_default' => false]);

        return $this->update(['is_default' => true]);
    }

    public function duplicate(string $newName): self
    {
        $clone = $this->replicate();
        $clone->name = $newName;
        $clone->is_default = false;
        $clone->save();

        // Clone levels
        foreach ($this->levels as $level) {
            $levelClone = $level->replicate();
            $levelClone->workflow_template_id = $clone->id;
            $levelClone->save();
        }

        // Clone rules
        foreach ($this->rules as $rule) {
            $ruleClone = $rule->replicate();
            $ruleClone->workflow_template_id = $clone->id;
            $ruleClone->save();
        }

        return $clone;
    }

    public function canBeDeleted(): bool
    {
        // Cannot delete if has active instances
        return !$this->instances()->whereIn('status', ['pending', 'in_progress'])->exists();
    }
}
