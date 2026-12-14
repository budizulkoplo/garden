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
        Schema::create('operational_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_unit_id')->constrained('company_units')->cascadeOnDelete();
            $table->date('expense_date');
            $table->string('category', 100);
            $table->string('description', 255);
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 20);
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_unit_id', 'expense_date'], 'operational_expenses_unit_date_index');
        });

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            $expensePermission = Permission::findOrCreate('garden.expenses', 'web');
            foreach (['admin', 'manager', 'cashier'] as $roleName) {
                Role::findOrCreate($roleName, 'web')->givePermissionTo($expensePermission);
            }

            Role::findOrCreate('cashier', 'web')
                ->givePermissionTo(Permission::findOrCreate('garden.purchases', 'web'));
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_expenses');

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            $cashier = Role::query()->where('name', 'cashier')->where('guard_name', 'web')->first();
            $purchasePermission = Permission::query()->where('name', 'garden.purchases')->where('guard_name', 'web')->first();
            if ($cashier && $purchasePermission) {
                $cashier->revokePermissionTo($purchasePermission);
            }

            Permission::query()
                ->where('name', 'garden.expenses')
                ->where('guard_name', 'web')
                ->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
