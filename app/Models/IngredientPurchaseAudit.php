<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientPurchaseAudit extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'ingredient_purchase_id',
        'user_id',
        'changes',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(IngredientPurchase::class, 'ingredient_purchase_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
