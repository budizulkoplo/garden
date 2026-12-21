<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetTransaction extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'nota_no',
        'namatransaksi',
        'tanggal',
        'vendor_name',
        'rekening_name',
        'paymen_method',
        'tgl_tempo',
        'subtotal',
        'ppn',
        'diskon',
        'total',
        'status',
        'bukti_nota',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'tgl_tempo' => 'date',
        'subtotal' => 'decimal:2',
        'ppn' => 'decimal:2',
        'diskon' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(AssetTransactionItem::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
