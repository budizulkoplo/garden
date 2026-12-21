<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;

class TransactionCategory extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'bool',
    ];
}
