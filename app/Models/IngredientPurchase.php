<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IngredientPurchase extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'invoice_number',
        'purchase_date',
        'supplier_name',
        'notes',
        'total',
        'payment_method',
        'due_date',
        'receipt_path',
        'paid_amount',
        'created_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'due_date' => 'date',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(IngredientPurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(IngredientPurchasePayment::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(IngredientPurchaseAudit::class);
    }
}
