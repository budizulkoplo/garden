<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'product_id',
        'pos_sale_id',
        'pos_preorder_id',
        'user_id',
        'type',
        'quantity',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }

    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PosPreOrder::class, 'pos_preorder_id');
    }
}
