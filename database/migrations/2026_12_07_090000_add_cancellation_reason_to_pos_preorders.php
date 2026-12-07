<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pos_preorders', 'cancellation_reason')) {
            Schema::table('pos_preorders', function (Blueprint $table): void {
                $table->text('cancellation_reason')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pos_preorders', 'cancellation_reason')) {
            Schema::table('pos_preorders', function (Blueprint $table): void {
                $table->dropColumn('cancellation_reason');
            });
        }
    }
};
