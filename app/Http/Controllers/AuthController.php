<?php

namespace App\Http\Controllers;

use App\Models\PosSale;
use App\Models\User;
use App\Services\KirisanWhatsAppService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function editPassword(): View
    {
        return view('auth.change-password', [
            'pageTitle' => 'Ubah Password',
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:5', 'confirmed'],
        ]);
        $user = User::query()->findOrFail((int) $request->session()->get('user_id'));

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('password.edit')
            ->with('success', 'Password berhasil diperbarui.');
    }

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

        $shiftStartedAt = now();
        $user->forceFill(['last_login_at' => $shiftStartedAt])->save();

        Session::put([
            'login' => true,
            'user_id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'level' => $user->level,
            'foto' => $user->foto,
            'email' => $user->email,
            'company_unit_id' => $user->is_system_admin ? null : $user->company_unit_id,
            'cashier_shift_started_at' => $shiftStartedAt->toIso8601String(),
            'cashier_shift_id' => (string) Str::uuid(),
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
        $user = User::query()->find(Session::get('user_id'));
        $shiftStartedAt = Session::get('cashier_shift_started_at')
            ?? $user?->last_login_at?->toIso8601String();
        $shiftId = Session::get('cashier_shift_id')
            ?? hash('sha256', $request->session()->getId());
        $shiftEndedAt = now();
        $summarySent = false;
        $summaryFailed = false;
        $summarySkipped = false;

        if ($user && $shiftStartedAt) {
            $shiftStartedAt = Carbon::parse($shiftStartedAt);
            $sales = PosSale::withoutGlobalScopes()
                ->with('companyUnit')
                ->where('cashier_id', $user->id)
                ->where('status', 'paid')
                ->whereBetween('sale_date', [$shiftStartedAt, $shiftEndedAt])
                ->orderBy('sale_date')
                ->get();

            foreach ($sales->groupBy('company_unit_id') as $unitSales) {
                $unit = $unitSales->first()->companyUnit;
                $result = app(KirisanWhatsAppService::class)->sendCashierShiftSummary(
                    $user,
                    $unit,
                    $unitSales,
                    $shiftStartedAt,
                    $shiftEndedAt,
                    $shiftId
                );

                $summarySent = $summarySent || $result === true;
                $summaryFailed = $summaryFailed || $result === false;
                $summarySkipped = $summarySkipped || $result === null;
            }
        }

        Auth::logout();

        Session::flush();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        $response = redirect('/login');

        if ($summaryFailed) {
            return $response->with('error', 'Logout berhasil, tetapi rekap transaksi gagal dikirim melalui WhatsApp. Silakan periksa log aplikasi.');
        }

        if ($summarySkipped) {
            return $response->with('error', 'Logout berhasil, tetapi nomor WhatsApp notifikasi belum tersedia sehingga rekap transaksi tidak terkirim.');
        }

        return $response->with(
            'success',
            $summarySent
                ? 'Logout berhasil. Rekap transaksi shift telah dikirim melalui WhatsApp.'
                : 'Logout berhasil'
        );

    }



}
