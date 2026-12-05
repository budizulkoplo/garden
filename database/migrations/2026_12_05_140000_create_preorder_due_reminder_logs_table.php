<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preorder_due_reminder_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->date('due_date');
            $table->unsignedTinyInteger('days_before');
            $table->timestamp('sent_at');
            $table->unique(
                ['company_unit_id', 'due_date', 'days_before'],
                'preorder_due_reminder_unit_date_days_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preorder_due_reminder_logs');
    }
};
