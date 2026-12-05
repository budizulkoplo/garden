<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_units', function (Blueprint $table): void {
            $table->string('whatsapp_notification_phone', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_units', function (Blueprint $table): void {
            $table->dropColumn('whatsapp_notification_phone');
        });
    }
};
