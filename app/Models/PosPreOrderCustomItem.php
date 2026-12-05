<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosPreOrderCustomItem extends Model
{
    use BelongsToCompanyUnit;

    protected $table = 'pos_preorder_custom_items';

    protected $fillable = [
        'company_unit_id',
        'pos_preorder_id',
        'name',
        'description',
        'specifications',
        'quantity',
        'unit_price',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PosPreOrder::class, 'pos_preorder_id');
    }
}
