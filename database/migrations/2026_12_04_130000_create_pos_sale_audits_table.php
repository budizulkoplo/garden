<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pos_sale_audits')) {
            Schema::create('pos_sale_audits', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->foreignId('pos_sale_id')->constrained('pos_sales')->cascadeOnDelete();
                $table->unsignedInteger('user_id')->nullable();
                $table->json('changes');
                $table->timestamps();
                $table->index(['company_unit_id', 'pos_sale_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sale_audits');
    }
};
