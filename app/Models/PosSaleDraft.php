<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;

class PosSaleDraft extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'cashier_id',
        'draft_data',
    ];

    protected $casts = [
        'draft_data' => 'array',
    ];
}
