<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantOrderItem extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'restaurant_order_id',
        'menu_item_id',
        'menu_name',
        'qty',
        'unit_price',
        'subtotal',
        'notes',
        'status',
        'prepared_at',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'prepared_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(RestaurantOrder::class, 'restaurant_order_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
