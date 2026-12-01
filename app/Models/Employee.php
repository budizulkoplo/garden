<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'employee_number',
        'name',
        'position',
        'phone',
        'email',
        'address',
        'birth_date',
        'hired_at',
        'employment_status',
        'notes',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'hired_at' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }
}
