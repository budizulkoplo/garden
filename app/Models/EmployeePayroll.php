<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayroll extends Model
{
    protected $fillable = ['employee_id', 'period', 'payroll_type', 'attendance_days', 'weekday_attendance_days', 'sunday_attendance_days', 'leave_days', 'late_minutes', 'base_salary', 'weekday_attendance_amount', 'sunday_attendance_amount', 'tenure_allowance', 'communication_allowance', 'transport_allowance', 'meal_allowance', 'insurance_allowance', 'position_allowance', 'overtime_amount', 'other_additions', 'bonus_total', 'loan_deduction', 'insurance_deduction', 'zakat_deduction', 'other_deductions', 'dynamic_components', 'gross_total', 'deduction_total', 'net_total', 'status', 'notes', 'generated_by'];
    protected $casts = ['period' => 'string', 'dynamic_components' => 'array'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
