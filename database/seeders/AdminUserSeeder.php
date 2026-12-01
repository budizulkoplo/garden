<?php

namespace Database\Seeders;

use App\Models\CompanyUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $username = env('APP_ADMIN_USERNAME', 'admin');
        $name = env('APP_ADMIN_NAME', 'Administrator');
        $email = env('APP_ADMIN_EMAIL', 'admin@local.test');
        $password = env('APP_ADMIN_PASSWORD');
        if (is_string($password) && $password !== '' && strlen($password) < 12) {
            throw new RuntimeException('APP_ADMIN_PASSWORD must contain at least 12 characters.');
        }

        $user = User::query()->where('username', $username)->first();
        if (! $user && (! is_string($password) || $password === '')) {
            throw new RuntimeException('Set APP_ADMIN_PASSWORD to a strong password before creating the bootstrap admin.');
        }

        $attributes = [
            'name' => $name,
            'email' => $email,
            'level' => 'admin',
            'is_active' => true,
        ];
        if (is_string($password) && $password !== '') {
            $attributes['password'] = Hash::make($password);
        }

        if ($user) {
            $user->fill($attributes)->save();
        } else {
            $user = User::query()->create($attributes + [
                'username' => $username,
                'password' => Hash::make($password),
            ]);
        }

        $hasSystemAdmin = User::query()->where('is_system_admin', true)->exists();
        $isBootstrapAdmin = ! $hasSystemAdmin && ! $user->is_system_admin;
        $user->forceFill([
            'is_system_admin' => $user->is_system_admin || $isBootstrapAdmin,
            'company_unit_id' => ($user->is_system_admin || $isBootstrapAdmin)
                ? null
                : ($user->company_unit_id ?: CompanyUnit::query()->where('code', 'DAISY-CREATIVE')->value('id')),
        ])->save();

        if (method_exists($user, 'assignRole') && Schema::hasTable('roles')) {
            $user->syncRoles(['admin']);
        }
    }
}
