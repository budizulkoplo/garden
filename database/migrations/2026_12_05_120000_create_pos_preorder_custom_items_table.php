<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_preorder_custom_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('pos_preorder_id')->constrained('pos_preorders')->cascadeOnDelete();
            $table->string('name');
            $table->text('description');
            $table->text('specifications');
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('subtotal', 14, 2);
            $table->timestamps();
            $table->index(['company_unit_id', 'pos_preorder_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_preorder_custom_items');
    }
};
