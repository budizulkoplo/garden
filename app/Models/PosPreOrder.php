<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosPreOrder extends Model
{
    use BelongsToCompanyUnit;

    protected $table = 'pos_preorders';

    protected $fillable = [
        'company_unit_id',
        'customer_id',
        'pos_sale_id',
        'order_number',
        'order_type',
        'title',
        'description',
        'specifications',
        'reference_photo_path',
        'pickup_at',
        'customer_name',
        'customer_phone',
        'status',
        'cancellation_reason',
        'subtotal',
        'discount',
        'discount_type',
        'discount_value',
        'total',
        'material_talangan',
        'amount_paid',
        'payment_status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'pickup_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'material_talangan' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosPreOrderItem::class, 'pos_preorder_id');
    }

    public function customItems(): HasMany
    {
        return $this->hasMany(PosPreOrderCustomItem::class, 'pos_preorder_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PosPreOrderPayment::class, 'pos_preorder_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(PosPreOrderAudit::class, 'pos_preorder_id');
    }

    public function getBalanceDueAttribute(): float
    {
        return max((float) $this->total - (float) $this->amount_paid, 0);
    }
}
