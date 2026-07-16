<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'restaurant_id',
        'branch_id',
        'reservation_number',
        'confirmation_code',
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'reservation_date',
        'reservation_time',
        'reservation_datetime',
        'party_size',
        'duration_minutes',
        'assigned_table_id',
        'assigned_tables',
        'area_id',
        'area_preference',
        'source',
        'source_platform',
        'booking_url',
        'status',
        'confirmed_at',
        'seated_at',
        'completed_at',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'special_requests',
        'preferences',
        'is_birthday',
        'is_anniversary',
        'occasion',
        'dietary_requirements',
        'requires_deposit',
        'deposit_amount',
        'deposit_status',
        'minimum_spend',
        'sms_sent',
        'sms_sent_at',
        'email_sent',
        'email_sent_at',
        'whatsapp_sent',
        'whatsapp_sent_at',
        'reminder_sent',
        'reminder_sent_at',
        'auto_assigned',
        'assigned_at',
        'assigned_by',
        'notes',
        'internal_notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'reservation_date' => 'date',
        'reservation_time' => 'datetime:H:i',
        'reservation_datetime' => 'datetime',
        'party_size' => 'integer',
        'duration_minutes' => 'integer',
        'assigned_tables' => 'array',
        'confirmed_at' => 'datetime',
        'seated_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'preferences' => 'array',
        'is_birthday' => 'boolean',
        'is_anniversary' => 'boolean',
        'requires_deposit' => 'boolean',
        'deposit_amount' => 'decimal:2',
        'minimum_spend' => 'decimal:2',
        'sms_sent' => 'boolean',
        'sms_sent_at' => 'datetime',
        'email_sent' => 'boolean',
        'email_sent_at' => 'datetime',
        'whatsapp_sent' => 'boolean',
        'whatsapp_sent_at' => 'datetime',
        'reminder_sent' => 'boolean',
        'reminder_sent_at' => 'datetime',
        'auto_assigned' => 'boolean',
        'assigned_at' => 'datetime',
    ];

    // ==========================================
    // RELATIONSHIPS
    // ==========================================

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignedTable(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'assigned_table_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(TableArea::class, 'area_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ReservationNotification::class);
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeByBranch($query, string $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByDate($query, $date)
    {
        return $query->whereDate('reservation_date', $date);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('reservation_datetime', '>=', now())
                    ->whereIn('status', ['pending', 'confirmed']);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeSeated($query)
    {
        return $query->where('status', 'seated');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeBySource($query, string $source)
    {
        return $query->where('source', $source);
    }

    public function scopeOnline($query)
    {
        return $query->whereIn('source', ['online', 'website', 'app']);
    }

    // ==========================================
    // METHODS
    // ==========================================

    /**
     * Generate confirmation code
     */
    public static function generateConfirmationCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (self::where('confirmation_code', $code)->exists());

        return $code;
    }

    /**
     * Confirm reservation
     */
    public function confirm(): void
    {
        $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Mark as seated
     */
    public function markAsSeated(): void
    {
        $this->update([
            'status' => 'seated',
            'seated_at' => now(),
        ]);
    }

    /**
     * Cancel reservation
     */
    public function cancel(string $reason = null, string $userId = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $userId ?? auth()->id(),
            'cancellation_reason' => $reason,
        ]);
    }
}
