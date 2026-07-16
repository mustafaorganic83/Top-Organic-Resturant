<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoyaltyTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id', 'name', 'name_en', 'min_points',
        'earn_multiplier', 'color', 'benefits', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'min_points' => 'integer',
            'earn_multiplier' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
