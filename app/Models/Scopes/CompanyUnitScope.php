<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Session;

class CompanyUnitScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Session::has('login')) {
            return;
        }

        $unitId = Session::get('company_unit_id');

        if (! $unitId) {
            $builder->whereRaw('1 = 0');
            return;
        }

        $builder->where($model->qualifyColumn('company_unit_id'), $unitId);
    }
}
