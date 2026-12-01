<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiningTable extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'name',
        'code',
        'capacity',
        'location',
        'qr_token',
        'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'bool',
    ];

    public function restaurantOrders(): HasMany
    {
        return $this->hasMany(RestaurantOrder::class);
    }
}
