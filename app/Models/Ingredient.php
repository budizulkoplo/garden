<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'code',
        'name',
        'unit',
        'stock',
        'minimum_stock',
        'latest_purchase_price',
        'selling_price',
        'price_unit_quantity',
        'is_active',
    ];

    protected $casts = [
        'stock' => 'decimal:3',
        'minimum_stock' => 'decimal:3',
        'latest_purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'price_unit_quantity' => 'decimal:3',
        'is_active' => 'bool',
    ];

    protected $appends = [
        'unit_cost',
    ];

    public function menuCompositions(): HasMany
    {
        return $this->hasMany(MenuItemIngredient::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_ingredients')
            ->withPivot(['quantity', 'unit'])
            ->withTimestamps();
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(IngredientStockMovement::class);
    }

    public function getUnitCostAttribute(): float
    {
        $baseQuantity = max((float) $this->price_unit_quantity, 0.001);

        return (float) $this->latest_purchase_price / $baseQuantity;
    }
}
