<?php

namespace Tests\Feature;

use App\Models\CompanyUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSessionPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_cookie_persists_and_manual_logout_ends_the_session(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'SESSION-TEST',
            'name' => 'Toko Sesi',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'persistent-session-user',
            'name' => 'User Sesi',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'cashier',
            'is_active' => true,
        ]);

        $response = $this->post(route('authenticate'), [
            'username' => $user->username,
            'password' => 'A-strong-test-password',
        ]);

        $response->assertRedirect(route('main'))
            ->assertSessionHas('login', true);
        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertGreaterThan(now()->addDays(399)->timestamp, $cookie->getExpiresTime());

        $this->get(route('login'))
            ->assertRedirect(route('main'))
            ->assertSessionHas('login', true);

        $this->get(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('login');

        $this->get(route('login'))->assertOk();
    }
}
