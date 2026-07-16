<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id', 'is_enabled', 'earn_rate', 'redeem_rate',
        'min_redeem_points', 'award_on_completion',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'award_on_completion' => 'boolean',
            'earn_rate' => 'decimal:4',
            'redeem_rate' => 'decimal:4',
            'min_redeem_points' => 'integer',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
