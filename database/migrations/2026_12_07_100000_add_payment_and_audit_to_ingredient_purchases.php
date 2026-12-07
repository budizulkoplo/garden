<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredient_purchases', function (Blueprint $table): void {
            $table->string('payment_method', 20)->default('cash');
            $table->date('due_date')->nullable();
            $table->string('receipt_path')->nullable();
            $table->decimal('paid_amount', 14, 2)->default(0);
        });

        DB::table('ingredient_purchases')->where('payment_method', 'cash')->update([
            'paid_amount' => DB::raw('total'),
        ]);

        Schema::create('ingredient_purchase_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('ingredient_purchase_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->dateTime('paid_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['company_unit_id', 'ingredient_purchase_id', 'paid_at'], 'purchase_payments_unit_purchase_paid_idx');
        });

        Schema::create('ingredient_purchase_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('ingredient_purchase_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->json('changes');
            $table->timestamps();
            $table->index(['company_unit_id', 'ingredient_purchase_id', 'created_at'], 'purchase_audits_unit_purchase_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_purchase_audits');
        Schema::dropIfExists('ingredient_purchase_payments');

        Schema::table('ingredient_purchases', function (Blueprint $table): void {
            $table->dropColumn(['payment_method', 'due_date', 'receipt_path', 'paid_amount']);
        });
    }
};
