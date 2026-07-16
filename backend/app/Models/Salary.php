<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Salary extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'employee_id',
        'period_year', 'period_month',
        'base_salary', 'overtime_hours', 'overtime_amount',
        'bonuses', 'deductions',
        'absent_days', 'absence_deduction',
        'total_amount',
        'status', 'paid_at', 'paid_by', 'payment_method', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'base_salary' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'bonuses' => 'decimal:2',
            'deductions' => 'decimal:2',
            'absence_deduction' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'period_year' => 'integer',
            'period_month' => 'integer',
            'absent_days' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
