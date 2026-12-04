<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_preorder_audits')) return;

        Schema::create('pos_preorder_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('pos_preorder_id')->constrained('pos_preorders')->cascadeOnDelete();
            $table->unsignedInteger('user_id')->nullable();
            $table->json('changes');
            $table->timestamps();
            $table->index(['company_unit_id', 'pos_preorder_id', 'created_at'], 'preorder_audits_unit_order_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_preorder_audits');
    }
};
