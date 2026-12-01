<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'image_path')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('image_path')->nullable();
            });
        }

        if (Schema::hasTable('menu_items')) {
            Schema::table('menu_items', function (Blueprint $table) {
                if (! Schema::hasColumn('menu_items', 'category')) {
                    $table->string('category', 100)->nullable();
                }
                if (! Schema::hasColumn('menu_items', 'image_path')) {
                    $table->string('image_path')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'image_path')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn('image_path'));
        }

        if (Schema::hasTable('menu_items')) {
            $columns = array_values(array_filter(['category', 'image_path'], fn ($column) => Schema::hasColumn('menu_items', $column)));
            if ($columns) {
                Schema::table('menu_items', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }
    }
};
