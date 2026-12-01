<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_shifts', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_work_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('work_shift_id')->nullable()->constrained('work_shifts')->nullOnDelete();
            $table->date('work_date');
            $table->string('status', 20)->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
            $table->index('work_date');
        });

        Schema::create('employee_leave_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('leave_type', 20);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('reason', 500);
            $table->string('attachment_path')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_notes', 500)->nullable();
            $table->timestamps();
            $table->index(['status', 'start_date']);
        });

        Schema::create('employee_salary_masters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('effective_date');
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->decimal('tenure_allowance', 14, 2)->default(0);
            $table->decimal('communication_allowance', 14, 2)->default(0);
            $table->decimal('transport_allowance', 14, 2)->default(0);
            $table->decimal('meal_allowance', 14, 2)->default(0);
            $table->decimal('insurance_allowance', 14, 2)->default(0);
            $table->decimal('position_allowance', 14, 2)->default(0);
            $table->decimal('insurance_deduction', 14, 2)->default(0);
            $table->boolean('is_verified')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'effective_date']);
        });

        Schema::create('employee_bonuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->char('period', 7);
            $table->decimal('amount', 14, 2);
            $table->string('description', 255);
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['period', 'employee_id']);
        });

        Schema::create('employee_payrolls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->char('period', 7);
            $table->unsignedSmallInteger('attendance_days')->default(0);
            $table->unsignedSmallInteger('leave_days')->default(0);
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->decimal('tenure_allowance', 14, 2)->default(0);
            $table->decimal('communication_allowance', 14, 2)->default(0);
            $table->decimal('transport_allowance', 14, 2)->default(0);
            $table->decimal('meal_allowance', 14, 2)->default(0);
            $table->decimal('insurance_allowance', 14, 2)->default(0);
            $table->decimal('position_allowance', 14, 2)->default(0);
            $table->decimal('overtime_amount', 14, 2)->default(0);
            $table->decimal('other_additions', 14, 2)->default(0);
            $table->decimal('bonus_total', 14, 2)->default(0);
            $table->decimal('loan_deduction', 14, 2)->default(0);
            $table->decimal('insurance_deduction', 14, 2)->default(0);
            $table->decimal('zakat_deduction', 14, 2)->default(0);
            $table->decimal('other_deductions', 14, 2)->default(0);
            $table->decimal('gross_total', 14, 2)->default(0);
            $table->decimal('deduction_total', 14, 2)->default(0);
            $table->decimal('net_total', 14, 2)->default(0);
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->unsignedInteger('generated_by')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'period']);
            $table->index(['period', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_payrolls');
        Schema::dropIfExists('employee_bonuses');
        Schema::dropIfExists('employee_salary_masters');
        Schema::dropIfExists('employee_leave_requests');
        Schema::dropIfExists('employee_work_schedules');
        Schema::dropIfExists('work_shifts');
    }
};
