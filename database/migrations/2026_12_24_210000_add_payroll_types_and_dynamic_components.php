<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_salary_masters', function (Blueprint $table): void {
            $table->string('payroll_type', 20)->default('staff')->after('employee_id');
            $table->decimal('sunday_attendance_amount', 14, 2)->default(0)->after('position_allowance');
            $table->decimal('weekday_attendance_amount', 14, 2)->default(0)->after('sunday_attendance_amount');
            $table->decimal('zakat_deduction', 14, 2)->default(0)->after('insurance_deduction');
            $table->json('dynamic_components')->nullable()->after('zakat_deduction');
        });

        Schema::table('employee_payrolls', function (Blueprint $table): void {
            $table->string('payroll_type', 20)->default('staff')->after('period');
            $table->unsignedSmallInteger('weekday_attendance_days')->default(0)->after('attendance_days');
            $table->unsignedSmallInteger('sunday_attendance_days')->default(0)->after('weekday_attendance_days');
            $table->decimal('weekday_attendance_amount', 14, 2)->default(0)->after('base_salary');
            $table->decimal('sunday_attendance_amount', 14, 2)->default(0)->after('weekday_attendance_amount');
            $table->json('dynamic_components')->nullable()->after('other_deductions');
        });
    }

    public function down(): void
    {
        Schema::table('employee_payrolls', function (Blueprint $table): void {
            $table->dropColumn([
                'payroll_type',
                'weekday_attendance_days',
                'sunday_attendance_days',
                'weekday_attendance_amount',
                'sunday_attendance_amount',
                'dynamic_components',
            ]);
        });

        Schema::table('employee_salary_masters', function (Blueprint $table): void {
            $table->dropColumn([
                'payroll_type',
                'sunday_attendance_amount',
                'weekday_attendance_amount',
                'zakat_deduction',
                'dynamic_components',
            ]);
        });
    }
};
