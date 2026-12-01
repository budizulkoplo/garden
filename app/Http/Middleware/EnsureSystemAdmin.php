<?php

namespace App\Http\Middleware;

use Closure;

class EnsureSystemAdmin
{
    public function handle($request, Closure $next)
    {
        $user = $request->attributes->get('authenticatedUser');

        abort_unless($user && $user->is_system_admin, 403, 'Akses hanya untuk admin sistem.');

        return $next($request);
    }
}
