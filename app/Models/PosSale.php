<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosSale extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'customer_id',
        'cashier_id',
        'invoice_number',
        'sale_date',
        'subtotal',
        'discount',
        'discount_type',
        'discount_value',
        'total',
        'material_talangan',
        'amount_received',
        'change_amount',
        'payment_method',
        'status',
        'notes',
    ];

    protected $casts = [
        'sale_date' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'material_talangan' => 'decimal:2',
        'amount_received' => 'decimal:2',
        'change_amount' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosSaleItem::class);
    }

    public function preOrder(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PosPreOrder::class, 'pos_sale_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(PosSaleAudit::class, 'pos_sale_id')->latest();
    }
}
