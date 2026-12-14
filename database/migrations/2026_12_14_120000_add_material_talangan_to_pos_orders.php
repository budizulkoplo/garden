<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pos_preorders', 'pos_sales'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'material_talangan')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->decimal('material_talangan', 14, 2)->default(0);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['pos_preorders', 'pos_sales'] as $tableName) {
            if (Schema::hasColumn($tableName, 'material_talangan')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('material_talangan');
                });
            }
        }
    }
};
