<?php

namespace App\Http\Middleware;

use Closure;

class EnsureMenuAccess
{
    public function handle($request, Closure $next)
    {
        $user = $request->attributes->get('authenticatedUser');
        if ($user?->is_system_admin) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if ($routeName === 'main') {
            $routeName = 'dashboard';
        }
        $menus = collect(config('garden_menus'));
        $menu = $menus->first(fn (array $item) => $item['route'] === $routeName);
        $prefix = $routeName;
        while (! $menu && is_string($prefix) && str_contains($prefix, '.')) {
            $prefix = substr($prefix, 0, strrpos($prefix, '.'));
            $menu = $menus->first(fn (array $item) => $item['route'] === $prefix . '.index' || $item['route'] === $prefix);
        }
        if ($menu && ! $user?->can($menu['permission'])) {
            abort(403, 'Role Anda belum diberi akses ke menu ini.');
        }

        return $next($request);
    }
}
