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

    public function test_user_can_change_their_password_to_five_characters(): void
    {
        $unit = CompanyUnit::query()->create([
            'code' => 'PASSWORD-TEST',
            'name' => 'Toko Password',
            'is_active' => true,
        ]);
        $user = User::query()->create([
            'company_unit_id' => $unit->id,
            'username' => 'password-change-user',
            'name' => 'User Password',
            'password' => Hash::make('A-strong-test-password'),
            'level' => 'cashier',
            'is_active' => true,
        ]);

        $this->post(route('authenticate'), [
            'username' => $user->username,
            'password' => 'A-strong-test-password',
        ])->assertRedirect(route('main'));

        $this->get(route('password.edit'))
            ->assertOk()
            ->assertSee('minimal 5 karakter');

        $this->post(route('password.update'), [
            'current_password' => 'A-strong-test-password',
            'password' => '12345',
            'password_confirmation' => '12345',
        ])->assertRedirect(route('password.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('12345', $user->fresh()->password));

        $this->from(route('password.edit'))
            ->post(route('password.update'), [
                'current_password' => '12345',
                'password' => '1234',
                'password_confirmation' => '1234',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');
    }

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
