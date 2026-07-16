<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasFactory;

    public const CATEGORY_MEAT = 'meat';
    public const CATEGORY_VEGETABLES = 'vegetables';
    public const CATEGORY_DAIRY = 'dairy';
    public const CATEGORY_BEVERAGES = 'beverages';
    public const CATEGORY_GROCERY = 'grocery';
    public const CATEGORY_CONSUMABLES = 'consumables';

    protected $fillable = [
        'restaurant_id',
        'name',
        'name_en',
        'sku',
        'barcode',
        'category',
        'unit',
        'cost_per_unit',
        'reorder_level',
        'reorder_quantity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'cost_per_unit' => 'decimal:4',
            'reorder_level' => 'decimal:3',
            'reorder_quantity' => 'decimal:3',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }
}
