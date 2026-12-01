<?php

namespace App\Models\Concerns;

use App\Models\CompanyUnit;
use App\Models\Scopes\CompanyUnitScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompanyUnit
{
    protected static function bootBelongsToCompanyUnit(): void
    {
        static::addGlobalScope(new CompanyUnitScope());

        static::creating(function ($model): void {
            if (! $model->getAttribute('company_unit_id') && session()->has('login')) {
                $unitId = session('company_unit_id');

                if (! $unitId) {
                    throw new \Illuminate\Auth\Access\AuthorizationException('Pilih unit toko sebelum menyimpan data.');
                }

                $model->setAttribute('company_unit_id', $unitId);
            }
        });
    }

    public function companyUnit(): BelongsTo
    {
        return $this->belongsTo(CompanyUnit::class);
    }
}
