<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetTransactionItem extends Model
{
    protected $fillable = [
        'asset_transaction_id',
        'idkodetransaksi',
        'description',
        'nominal',
        'jml',
        'total',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'jml' => 'decimal:3',
        'total' => 'decimal:2',
    ];

    public function assetTransaction(): BelongsTo
    {
        return $this->belongsTo(AssetTransaction::class);
    }
}
