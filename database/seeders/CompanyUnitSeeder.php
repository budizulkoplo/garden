<?php

namespace Database\Seeders;

use App\Models\CompanyUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CompanyUnitSeeder extends Seeder
{
    public function run(): void
    {
        $daisy = CompanyUnit::query()->firstOrCreate(
            ['code' => 'DAISY-CREATIVE'],
            ['name' => 'Daisy Creative', 'is_active' => true]
        );
        if (! $daisy->logo_path || $daisy->logo_path === 'da.jpeg') {
            $daisy->forceFill(['logo_path' => 'dk-trans.png'])->save();
        }

        $jungle = CompanyUnit::query()->firstOrCreate(
            ['code' => 'JUNGLE-AQUATIC'],
            ['name' => 'Jungle Aquatic', 'is_active' => true]
        );
        if (! $jungle->logo_path || $jungle->logo_path === 'ja.jpeg') {
            $jungle->forceFill(['logo_path' => 'ja-trans.png'])->save();
        }

        $testPassword = env('APP_TEST_USER_PASSWORD');
        if (is_string($testPassword) && $testPassword !== '' && ! app()->environment('local', 'testing')) {
            throw new RuntimeException('APP_TEST_USER_PASSWORD is only allowed in local or testing environments.');
        }

        $users = [
            'eekhlas' => ['name' => 'Eekhlas', 'company_unit_id' => null, 'is_system_admin' => true, 'level' => 'superadmin'],
            'budizul' => ['name' => 'Budizul', 'company_unit_id' => null, 'is_system_admin' => true, 'level' => 'superadmin'],
            'amal' => ['name' => 'Amal', 'company_unit_id' => $jungle->id, 'is_system_admin' => false, 'level' => 'cashier'],
            'ayu' => ['name' => 'Ayu', 'company_unit_id' => $daisy->id, 'is_system_admin' => false, 'level' => 'cashier'],
        ];

        foreach ($users as $username => $attributes) {
            $user = User::query()->whereRaw('LOWER(username) = ?', [$username])->first();
            if (! $user && (! is_string($testPassword) || $testPassword === '')) {
                continue;
            }

            if (! $user) {
                $user = new User(['username' => $username, 'is_active' => true]);
            }

            $user->forceFill($attributes);
            if (is_string($testPassword) && $testPassword !== '') {
                $user->password = Hash::make($testPassword);
            }
            $user->save();
        }
    }
}
