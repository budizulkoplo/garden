<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

class AuthController extends Controller
{

    /*
    |--------------------------------------------------------------------------
    | Form Login
    |--------------------------------------------------------------------------
    */

    public function login()
    {
        if (Session::get('login')) {
            $user = User::query()->find(Session::get('user_id'));

            if ($user) {
                return redirect()->route(
                    $user->is_system_admin && ! Session::get('company_unit_id')
                        ? 'company-units.index'
                        : 'main'
                );
            }

            Session::flush();
        }

        return view('auth.pos-login');
    }



    /*
    |--------------------------------------------------------------------------
    | Proses Login
    |--------------------------------------------------------------------------
    */

    public function authenticate(Request $request)
    {

        $request->validate([
            'username' => 'required',
            'password' => 'required'
        ]);

        $user = User::query()
            ->where('username', $request->username)
            ->where('is_active', true)
            ->when(
                Schema::hasColumn('users', 'deleted_at'),
                fn ($query) => $query->whereNull('deleted_at')
            )
            ->first();

        if (! $user) {
            return back()
                ->withInput()
                ->with('error', 'Username tidak ditemukan');
        }

        if (! Hash::check($request->password, $user->password)) {
            return back()
                ->withInput()
                ->with('error', 'Password salah');
        }

        if (! $user->is_system_admin && ! $user->company_unit_id) {
            return back()
                ->withInput()
                ->with('error', 'Akun ini belum ditetapkan ke unit toko. Hubungi admin sistem.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        Session::put([
            'login' => true,
            'user_id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'level' => $user->level,
            'foto' => $user->foto,
            'email' => $user->email,
            'company_unit_id' => $user->is_system_admin ? null : $user->company_unit_id,
        ]);

        return redirect()
            ->route($user->is_system_admin ? 'company-units.index' : 'main')
            ->with('success', 'Login berhasil');

    }




    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request)
    {
        Auth::logout();

        Session::flush();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login')
                ->with('success', 'Logout berhasil');

    }



}
