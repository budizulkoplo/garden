<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompanyUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo as BelongsToRelation;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use BelongsToCompanyUnit;

    protected $fillable = [
        'company_unit_id',
        'asset_transaction_id',
        'kode_aset',
        'nama_aset',
        'idkodetransaksi',
        'tanggal_pembelian',
        'tanggal_mulai_susut',
        'harga_perolehan',
        'nilai_residu',
        'umur_ekonomis',
        'metode_penyusutan',
        'persentase_susut',
        'status',
        'lokasi',
        'pic',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_pembelian' => 'date',
        'tanggal_mulai_susut' => 'date',
        'harga_perolehan' => 'decimal:2',
        'nilai_residu' => 'decimal:2',
        'persentase_susut' => 'decimal:2',
    ];

    public function transaction(): BelongsToRelation
    {
        return $this->belongsTo(AssetTransaction::class, 'asset_transaction_id');
    }

    public function depreciations(): HasMany
    {
        return $this->hasMany(AssetDepreciation::class);
    }

    public function latestDepreciation(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AssetDepreciation::class)->latestOfMany('periode');
    }

    public function calculateMonthlyDepreciation(): float
    {
        if ($this->metode_penyusutan === 'garis_lurus') {
            return max(0, ((float) $this->harga_perolehan - (float) $this->nilai_residu) / max(1, (int) $this->umur_ekonomis));
        }

        if ($this->metode_penyusutan === 'saldo_menurun') {
            return max(0, (float) $this->nilai_buku * ((float) $this->persentase_susut / 100 / 12));
        }

        return 0;
    }

    public function getNilaiBukuAttribute(): float
    {
        $latest = $this->relationLoaded('latestDepreciation')
            ? $this->getRelation('latestDepreciation')
            : $this->latestDepreciation()->first();

        return (float) $this->harga_perolehan - (float) ($latest?->akumulasi_penyusutan ?? 0);
    }

    public static function generateKodeAset(): string
    {
        $prefix = 'AST-' . session('company_unit_id') . '-' . now()->format('Ym');
        $last = static::query()->where('kode_aset', 'like', $prefix . '-%')->orderByDesc('kode_aset')->first();
        $next = $last ? ((int) substr($last->kode_aset, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
