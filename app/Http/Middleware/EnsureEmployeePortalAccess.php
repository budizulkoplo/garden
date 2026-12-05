<?php

namespace App\Http\Middleware;

use App\Models\CompanyUnit;
use App\Models\Employee;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeePortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('login')) {
            return redirect()->route('mobile.login');
        }

        $user = User::query()->find($request->session()->get('user_id'));
        if (! $user || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('mobile.login')->with('error', 'Sesi login tidak valid. Silakan masuk kembali.');
        }

        $employee = Employee::query()
            ->where('user_id', $user->id)
            ->where('employment_status', 'active')
            ->first();
        $unit = $user->company_unit_id
            ? CompanyUnit::query()->where('is_active', true)->find($user->company_unit_id)
            : null;

        if (! $employee || ! $unit || $user->is_system_admin) {
            return redirect()->route('mobile.login')->with('error', 'Akun ini belum terhubung ke pegawai aktif pada unit toko.');
        }

        $request->session()->put('company_unit_id', $unit->id);
        $request->attributes->set('authenticatedUser', $user);
        $request->attributes->set('mobileEmployee', $employee);

        return $next($request);
    }
}
