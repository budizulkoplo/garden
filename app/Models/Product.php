<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'product_category_id',
        'sku',
        'name',
        'description',
        'image_path',
        'unit',
        'cost_price',
        'selling_price',
        'stock',
        'minimum_stock',
        'track_stock',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'stock' => 'decimal:3',
        'minimum_stock' => 'decimal:3',
        'track_stock' => 'bool',
        'is_active' => 'bool',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'product_ingredients')
            ->withPivot(['quantity', 'unit'])
            ->withTimestamps();
    }

    public function getHasRecipeAttribute(): bool
    {
        return $this->ingredients->isNotEmpty();
    }

    public function getRecipeCostAttribute(): float
    {
        if ($this->ingredients->isEmpty()) {
            return (float) $this->cost_price;
        }

        return $this->ingredients->sum(
            fn (Ingredient $ingredient) => (float) $ingredient->unit_cost * (float) $ingredient->pivot->quantity
        );
    }

    public function getAvailableQuantityAttribute(): float
    {
        if ($this->ingredients->isEmpty()) {
            return (float) $this->stock;
        }

        $available = $this->ingredients->min(
            fn (Ingredient $ingredient) => (float) $ingredient->stock / max((float) $ingredient->pivot->quantity, 0.001)
        );

        return floor(max((float) $available, 0) * 1000) / 1000;
    }
}
