<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayroll extends Model
{
    protected $fillable = ['employee_id', 'period', 'attendance_days', 'leave_days', 'late_minutes', 'base_salary', 'tenure_allowance', 'communication_allowance', 'transport_allowance', 'meal_allowance', 'insurance_allowance', 'position_allowance', 'overtime_amount', 'other_additions', 'bonus_total', 'loan_deduction', 'insurance_deduction', 'zakat_deduction', 'other_deductions', 'gross_total', 'deduction_total', 'net_total', 'status', 'notes', 'generated_by'];
    protected $casts = ['period' => 'string'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
