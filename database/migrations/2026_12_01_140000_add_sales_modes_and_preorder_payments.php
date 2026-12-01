<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ingredients', 'selling_price')) {
            Schema::table('ingredients', function (Blueprint $table) {
                $table->decimal('selling_price', 14, 2)->default(0)->after('latest_purchase_price');
            });
        }

        if (! Schema::hasColumn('pos_sale_items', 'item_type')) {
            Schema::table('pos_sale_items', function (Blueprint $table) {
                $table->string('item_type', 20)->default('product')->after('pos_sale_id');
            });
        }

        if (! Schema::hasColumn('pos_sale_items', 'ingredient_id')) {
            Schema::table('pos_sale_items', function (Blueprint $table) {
                $table->foreignId('ingredient_id')->nullable()->after('product_id')->constrained('ingredients')->nullOnDelete();
            });
        }

        foreach ([
            'order_type' => fn (Blueprint $table) => $table->string('order_type', 20)->default('product')->after('order_number'),
            'title' => fn (Blueprint $table) => $table->string('title')->nullable()->after('order_type'),
            'description' => fn (Blueprint $table) => $table->text('description')->nullable()->after('title'),
            'specifications' => fn (Blueprint $table) => $table->text('specifications')->nullable()->after('description'),
            'amount_paid' => fn (Blueprint $table) => $table->decimal('amount_paid', 14, 2)->default(0)->after('total'),
            'payment_status' => fn (Blueprint $table) => $table->string('payment_status', 20)->default('unpaid')->after('amount_paid'),
        ] as $column => $definition) {
            if (! Schema::hasColumn('pos_preorders', $column)) {
                Schema::table('pos_preorders', $definition);
            }
        }

        if (! Schema::hasTable('pos_preorder_payments')) {
            Schema::create('pos_preorder_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
                $table->foreignId('pos_preorder_id')->constrained('pos_preorders')->cascadeOnDelete();
                $table->foreignId('pos_sale_id')->nullable()->constrained('pos_sales')->nullOnDelete();
                $table->unsignedInteger('user_id')->nullable();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                $table->string('payment_type', 20);
                $table->string('payment_method', 30);
                $table->decimal('amount', 14, 2);
                $table->dateTime('paid_at');
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['company_unit_id', 'pos_preorder_id', 'paid_at'], 'pos_preorder_payments_unit_order_paid_idx');
            });
        } elseif (! Schema::hasIndex('pos_preorder_payments', 'pos_preorder_payments_unit_order_paid_idx')) {
            Schema::table('pos_preorder_payments', function (Blueprint $table) {
                $table->index(['company_unit_id', 'pos_preorder_id', 'paid_at'], 'pos_preorder_payments_unit_order_paid_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_preorder_payments');

        Schema::table('pos_preorders', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'title', 'description', 'specifications', 'amount_paid', 'payment_status']);
        });

        Schema::table('pos_sale_items', function (Blueprint $table) {
            $table->dropForeign(['ingredient_id']);
            $table->dropColumn(['ingredient_id', 'item_type']);
        });

        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropColumn('selling_price');
        });
    }
};
