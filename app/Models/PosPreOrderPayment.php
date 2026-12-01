<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosPreOrderPayment extends Model
{
    use BelongsToCompanyUnit;

    protected $table = 'pos_preorder_payments';

    protected $fillable = [
        'company_unit_id',
        'pos_preorder_id',
        'pos_sale_id',
        'user_id',
        'payment_type',
        'payment_method',
        'amount',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function preOrder(): BelongsTo
    {
        return $this->belongsTo(PosPreOrder::class, 'pos_preorder_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }
}
