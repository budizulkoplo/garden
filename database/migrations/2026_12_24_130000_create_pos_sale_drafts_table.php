<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_sale_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->unsignedInteger('cashier_id');
            $table->foreign('cashier_id')->references('id')->on('users')->cascadeOnDelete();
            $table->json('draft_data');
            $table->timestamps();
            $table->index(['company_unit_id', 'cashier_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sale_drafts');
    }
};
