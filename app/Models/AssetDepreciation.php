<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDepreciation extends Model
{
    protected $fillable = [
        'asset_id',
        'periode',
        'bulan_ke',
        'nilai_penyusutan',
        'akumulasi_penyusutan',
        'nilai_buku',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'periode' => 'date',
        'nilai_penyusutan' => 'decimal:2',
        'akumulasi_penyusutan' => 'decimal:2',
        'nilai_buku' => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
