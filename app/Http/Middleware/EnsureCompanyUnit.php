<?php

namespace App\Http\Middleware;

use Closure;

class EnsureCompanyUnit
{
    public function handle($request, Closure $next)
    {
        if ($request->routeIs('company-units.*', 'users.*', 'roles.*', 'role-menus.*')) {
            return $next($request);
        }

        if (! $request->session()->get('company_unit_id')) {
            return redirect()
                ->route('company-units.index')
                ->with('warning', 'Pilih unit toko sebelum membuka transaksi.');
        }

        return $next($request);
    }
}
