<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_preorders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('pos_sale_id')->nullable()->constrained('pos_sales')->nullOnDelete();
            $table->string('order_number', 80);
            $table->dateTime('pickup_at');
            $table->string('customer_name');
            $table->string('customer_phone', 50)->nullable();
            $table->string('status', 20)->default('reserved');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_unit_id', 'order_number']);
            $table->index(['company_unit_id', 'pickup_at', 'status']);
        });

        Schema::create('pos_preorder_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('pos_preorder_id')->constrained('pos_preorders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('product_name');
            $table->string('sku', 80);
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2);
            $table->boolean('stock_reserved')->default(false);
            $table->timestamps();
        });

        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreignId('pos_preorder_id')
                ->nullable()
                ->after('pos_sale_id')
                ->constrained('pos_preorders')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropForeign(['pos_preorder_id']);
            $table->dropColumn('pos_preorder_id');
        });

        Schema::dropIfExists('pos_preorder_items');
        Schema::dropIfExists('pos_preorders');
    }
};
