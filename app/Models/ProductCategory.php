<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = ['company_unit_id', 'name'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
