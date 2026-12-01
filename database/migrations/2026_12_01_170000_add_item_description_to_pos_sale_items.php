<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pos_sale_items') && ! Schema::hasColumn('pos_sale_items', 'item_description')) {
            Schema::table('pos_sale_items', function (Blueprint $table) {
                $table->text('item_description')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pos_sale_items') && Schema::hasColumn('pos_sale_items', 'item_description')) {
            Schema::table('pos_sale_items', function (Blueprint $table) {
                $table->dropColumn('item_description');
            });
        }
    }
};
