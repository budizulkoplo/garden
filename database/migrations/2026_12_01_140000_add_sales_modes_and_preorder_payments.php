<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->decimal('selling_price', 14, 2)->default(0)->after('latest_purchase_price');
        });

        Schema::table('pos_sale_items', function (Blueprint $table) {
            $table->string('item_type', 20)->default('product')->after('pos_sale_id');
            $table->foreignId('ingredient_id')->nullable()->after('product_id')->constrained('ingredients')->nullOnDelete();
        });

        Schema::table('pos_preorders', function (Blueprint $table) {
            $table->string('order_type', 20)->default('product')->after('order_number');
            $table->string('title')->nullable()->after('order_type');
            $table->text('description')->nullable()->after('title');
            $table->text('specifications')->nullable()->after('description');
            $table->decimal('amount_paid', 14, 2)->default(0)->after('total');
            $table->string('payment_status', 20)->default('unpaid')->after('amount_paid');
        });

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
            $table->index(['company_unit_id', 'pos_preorder_id', 'paid_at']);
        });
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
