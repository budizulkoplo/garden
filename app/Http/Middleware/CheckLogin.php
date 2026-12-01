<?php

namespace App\Http\Middleware;

use App\Models\CompanyUnit;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;

class CheckLogin
{
    public function handle($request, Closure $next)
    {
        if (! $request->session()->get('login')) {
            return redirect()->route('login');
        }

        $user = User::query()->find($request->session()->get('user_id'));

        if (! $user || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Sesi login tidak valid. Silakan masuk kembali.');
        }

        if ($user->is_system_admin) {
            $activeUnitId = $request->session()->get('company_unit_id');
            $activeUnit = $activeUnitId
                ? CompanyUnit::query()->where('is_active', true)->find($activeUnitId)
                : null;

            if (! $activeUnit) {
                $request->session()->forget('company_unit_id');
            }
        } else {
            $activeUnit = $user->company_unit_id
                ? CompanyUnit::query()->where('is_active', true)->find($user->company_unit_id)
                : null;

            if (! $activeUnit) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('error', 'Akun ini belum ditetapkan ke unit toko yang aktif.');
            }

            $request->session()->put('company_unit_id', $activeUnit->id);
        }

        $request->attributes->set('authenticatedUser', $user);
        $request->attributes->set('activeCompanyUnit', $activeUnit);

        return $next($request);
    }
}