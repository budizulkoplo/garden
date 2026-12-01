<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $unitScopedTables = [
        'customers',
        'ingredients',
        'menu_items',
        'menu_item_ingredients',
        'dining_tables',
        'catering_orders',
        'catering_order_items',
        'restaurant_orders',
        'restaurant_order_items',
        'ingredient_purchases',
        'ingredient_purchase_items',
        'stock_opnames',
        'stock_opname_items',
        'restaurant_profiles',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('company_units')) {
            Schema::create('company_units', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name');
                $table->string('phone', 50)->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'company_unit_id')) {
                $table->foreignId('company_unit_id')->nullable()->constrained('company_units')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'is_system_admin')) {
                $table->boolean('is_system_admin')->default(false);
            }
        });

        foreach ($this->unitScopedTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'company_unit_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('company_unit_id')->nullable()->constrained('company_units')->nullOnDelete();
                });
            }
        }

        if (! Schema::hasTable('product_categories')) {
            Schema::create('product_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->string('name');
                $table->timestamps();
                $table->unique(['company_unit_id', 'name']);
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->foreignId('product_category_id')->nullable()->constrained('product_categories')->nullOnDelete();
                $table->string('sku', 80);
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('unit', 30)->default('pcs');
                $table->decimal('cost_price', 14, 2)->default(0);
                $table->decimal('selling_price', 14, 2)->default(0);
                $table->decimal('stock', 14, 3)->default(0);
                $table->decimal('minimum_stock', 14, 3)->default(0);
                $table->boolean('track_stock')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['company_unit_id', 'sku']);
                $table->index(['company_unit_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('pos_sales')) {
            Schema::create('pos_sales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->unsignedInteger('cashier_id')->nullable();
                $table->foreign('cashier_id')->references('id')->on('users')->nullOnDelete();
                $table->string('invoice_number', 80);
                $table->dateTime('sale_date');
                $table->decimal('subtotal', 14, 2)->default(0);
                $table->decimal('discount', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->decimal('amount_received', 14, 2)->default(0);
                $table->decimal('change_amount', 14, 2)->default(0);
                $table->string('payment_method', 30)->default('cash');
                $table->string('status', 20)->default('paid');
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['company_unit_id', 'invoice_number']);
                $table->index(['company_unit_id', 'sale_date']);
            });
        } else {
            Schema::table('pos_sales', function (Blueprint $table) {
                $table->unsignedInteger('cashier_id')->nullable()->change();
            });

            $hasCashierForeignKey = collect(Schema::getForeignKeys('pos_sales'))
                ->contains(fn (array $foreignKey) => in_array('cashier_id', $foreignKey['columns'], true));

            if (! $hasCashierForeignKey) {
                Schema::table('pos_sales', function (Blueprint $table) {
                    $table->foreign('cashier_id')->references('id')->on('users')->nullOnDelete();
                });
            }
        }

        if (! Schema::hasTable('pos_sale_items')) {
            Schema::create('pos_sale_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->foreignId('pos_sale_id')->constrained('pos_sales')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('product_name');
                $table->string('sku', 80);
                $table->decimal('quantity', 14, 3);
                $table->decimal('unit_price', 14, 2);
                $table->decimal('unit_cost', 14, 2)->default(0);
                $table->decimal('subtotal', 14, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('inventory_movements')) {
            Schema::create('inventory_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('pos_sale_id')->nullable()->constrained('pos_sales')->nullOnDelete();
                $table->unsignedInteger('user_id')->nullable();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                $table->string('type', 30);
                $table->decimal('quantity', 14, 3);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['company_unit_id', 'created_at']);
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('pos_sale_items');
        Schema::dropIfExists('pos_sales');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');

        foreach (array_merge(['users'], $this->unitScopedTables) as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'company_unit_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropForeign($tableName . '_company_unit_id_foreign');
                $table->dropColumn('company_unit_id');

                if ($tableName === 'users') {
                    $table->dropColumn('is_system_admin');
                }
            });
        }

        Schema::dropIfExists('company_units');
    }
};
