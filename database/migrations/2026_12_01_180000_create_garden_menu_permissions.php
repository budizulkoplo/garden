<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $legacyMap = [
            'garden.dashboard' => ['dashboard.view'],
            'garden.pos' => ['restaurant-orders.view'],
            'garden.preorders' => ['catering-orders.view'],
            'garden.reports' => ['reports.view'],
            'garden.reports.sales' => ['reports.view'],
            'garden.reports.inventory' => ['reports.view'],
            'garden.reports.purchases' => ['reports.view'],
            'garden.products' => ['menu-items.view'],
            'garden.customers' => ['customers.view'],
            'garden.ingredients' => ['ingredients.view'],
            'garden.purchases' => ['purchases.view'],
            'garden.inventory' => ['ingredients.view'],
            'garden.stock-opnames' => ['stock-opnames.view'],
        ];

        foreach ($legacyMap as $permissionName => $legacyNames) {
            $permission = Permission::findOrCreate($permissionName, 'web');
            foreach (Role::query()->where('guard_name', 'web')->get() as $role) {
                $legacyIds = Permission::query()->where('guard_name', 'web')->whereIn('name', $legacyNames)->pluck('id');
                if ($role->permissions()->whereIn('permissions.id', $legacyIds)->exists()) {
                    DB::table('role_has_permissions')->updateOrInsert([
                        'role_id' => $role->id,
                        'permission_id' => $permission->id,
                    ]);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        $names = collect(config('garden_menus'))->pluck('permission');
        Permission::query()->where('guard_name', 'web')->whereIn('name', $names)->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
