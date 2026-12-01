<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;

class RestaurantProfile extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'name',
        'phone',
        'email',
        'address',
        'logo_path',
        'description',
    ];
}
