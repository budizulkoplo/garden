<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pos_sales', 'pos_preorders'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (! Schema::hasColumn($tableName, 'discount_type')) {
                    $table->string('discount_type', 20)->default('amount');
                }
                if (! Schema::hasColumn($tableName, 'discount_value')) {
                    $table->decimal('discount_value', 14, 2)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['pos_sales', 'pos_preorders'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $columns = array_values(array_filter(
                        ['discount_type', 'discount_value'],
                        fn (string $column): bool => Schema::hasColumn($tableName, $column)
                    ));
                    if ($columns !== []) {
                        $table->dropColumn($columns);
                    }
                });
            }
        }
    }
};
