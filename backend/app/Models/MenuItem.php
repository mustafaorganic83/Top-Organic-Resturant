<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'restaurant_id',
        'category_id',
        'name',
        'name_en',
        'description',
        'description_en',
        'image',
        'price',
        'cost',
        'calories',
        'preparation_time',
        'ingredients',
        'allergens',
        'tags',
        'is_available',
        'is_featured',
        'is_spicy',
        'is_vegetarian',
        'is_vegan',
        'sort_order',
        'kitchen_station',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost' => 'decimal:2',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
            'is_spicy' => 'boolean',
            'is_vegetarian' => 'boolean',
            'is_vegan' => 'boolean',
            'calories' => 'integer',
            'preparation_time' => 'integer',
            'sort_order' => 'integer',
            'ingredients' => 'array',
            'allergens' => 'array',
            'tags' => 'array',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MenuItemVariant::class);
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(MenuItemModifier::class);
    }

    public function recipe(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function getProfitMarginAttribute(): float
    {
        if (!$this->cost || $this->cost == 0) return 0;
        return round((($this->price - $this->cost) / $this->price) * 100, 2);
    }
}
