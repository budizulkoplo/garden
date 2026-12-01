<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_ingredients')) {
            Schema::create('product_ingredients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
                $table->decimal('quantity', 14, 3);
                $table->string('unit', 20);
                $table->timestamps();
            });
        }

        $recipeUniqueIndex = 'prod_ing_unit_product_ingredient_unique';
        $hasRecipeUniqueIndex = collect(Schema::getIndexes('product_ingredients'))
            ->contains(fn (array $index) => $index['name'] === $recipeUniqueIndex);
        if (! $hasRecipeUniqueIndex) {
            Schema::table('product_ingredients', function (Blueprint $table) use ($recipeUniqueIndex) {
                $table->unique(['company_unit_id', 'product_id', 'ingredient_id'], $recipeUniqueIndex);
            });
        }

        Schema::create('ingredient_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            $table->foreignId('ingredient_purchase_id')->nullable()->constrained('ingredient_purchases')->nullOnDelete();
            $table->foreignId('stock_opname_id')->nullable()->constrained('stock_opnames')->nullOnDelete();
            $table->foreignId('pos_sale_id')->nullable()->constrained('pos_sales')->nullOnDelete();
            $table->foreignId('pos_preorder_id')->nullable()->constrained('pos_preorders')->nullOnDelete();
            $table->unsignedInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('type', 30);
            $table->decimal('quantity', 14, 3);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['company_unit_id', 'created_at']);
        });

        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->string('item_type')->default('ingredient');
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn(['product_id', 'item_type']);
        });

        Schema::dropIfExists('ingredient_stock_movements');
        Schema::dropIfExists('product_ingredients');
    }
};
