<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['company_unit_id', 'name']);
            $table->index(['company_unit_id', 'is_active']);
        });

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            $permission = Permission::findOrCreate('garden.transaction-categories', 'web');
            foreach (['admin', 'manager'] as $roleName) {
                Role::findOrCreate($roleName, 'web')->givePermissionTo($permission);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_categories');

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            Permission::query()
                ->where('guard_name', 'web')
                ->where('name', 'garden.transaction-categories')
                ->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
