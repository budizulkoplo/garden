<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'stock_opname_id',
        'item_type',
        'ingredient_id',
        'product_id',
        'ingredient_name',
        'system_stock',
        'actual_stock',
        'difference',
        'unit',
        'notes',
    ];

    protected $casts = [
        'system_stock' => 'decimal:3',
        'actual_stock' => 'decimal:3',
        'difference' => 'decimal:3',
    ];

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
