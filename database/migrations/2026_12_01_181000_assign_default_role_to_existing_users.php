<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $role = Role::findOrCreate('cashier', 'web');
        foreach (['garden.dashboard', 'garden.pos', 'garden.preorders', 'garden.products', 'garden.customers'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }

        User::query()->where('is_system_admin', false)->whereDoesntHave('roles')->each(function (User $user) use ($role): void {
            $user->assignRole($role);
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Existing user role assignments are retained during rollback.
    }
};
