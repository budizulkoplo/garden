<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        foreach (collect(config('garden_menus'))->where('group', 'HRIS')->pluck('permission') as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permissions = collect(config('garden_menus'))->where('group', 'HRIS')->pluck('permission');
        Permission::query()->where('guard_name', 'web')->whereIn('name', $permissions)->get()->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
