<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSalaryMaster extends Model
{
    protected $fillable = ['employee_id', 'effective_date', 'base_salary', 'tenure_allowance', 'communication_allowance', 'transport_allowance', 'meal_allowance', 'insurance_allowance', 'position_allowance', 'insurance_deduction', 'is_verified', 'notes'];
    protected $casts = ['effective_date' => 'date', 'is_verified' => 'boolean'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
