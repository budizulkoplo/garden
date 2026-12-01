<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;
    use SoftDeletes;

    protected $table = 'users';

    protected $guard_name = 'web';

    protected $fillable =
    [
        'company_unit_id',
        'is_system_admin',
        'username',
        'name',
        'email',
        'phone',
        'password',
        'level',
        'foto',
        'is_active',
        'last_login_at',
    ];

    protected $hidden =
    [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'company_unit_id' => 'integer',
        'is_system_admin' => 'boolean',
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    public function companyUnit(): BelongsTo
    {
        return $this->belongsTo(CompanyUnit::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }
}
