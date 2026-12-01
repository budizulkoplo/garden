<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleManagementController extends Controller
{
    public function index(): View
    {
        return view('roles.index', [
            'roles' => Role::query()->where('guard_name', 'web')->withCount('users')->with('permissions')->orderBy('name')->get(),
            'menus' => collect(config('garden_menus'))->groupBy('group'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9 _.-]+$/', Rule::unique('roles', 'name')->where('guard_name', 'web')],
        ]);

        Role::query()->create(['name' => trim($validated['name']), 'guard_name' => 'web']);

        return back()->with('success', 'Role berhasil dibuat. Atur menu yang dapat diakses melalui menu Role & Menu.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9 _.-]+$/', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id)],
        ]);
        $role->update(['name' => trim($validated['name'])]);

        return back()->with('success', 'Nama role berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if(strtolower($role->name) === 'admin', 422, 'Role admin bawaan tidak dapat dihapus.');
        abort_if($role->users()->exists(), 422, 'Role masih dipakai pengguna. Lepas role dari pengguna terlebih dahulu.');
        $role->delete();

        return back()->with('success', 'Role berhasil dihapus.');
    }

    public function menus(Request $request): View
    {
        $roles = Role::query()->where('guard_name', 'web')->with('permissions')->orderBy('name')->get();
        $selectedRole = $roles->firstWhere('id', (int) $request->query('role')) ?? $roles->first();

        return view('roles.menus', [
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'menus' => collect(config('garden_menus'))->groupBy('group'),
        ]);
    }

    public function updateMenus(Request $request, Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        $menuPermissions = collect(config('garden_menus'))->pluck('permission')->all();
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', 'string', Rule::in($menuPermissions)],
        ]);

        DB::transaction(function () use ($role, $validated, $menuPermissions): void {
            $permissions = collect($menuPermissions)->map(fn (string $name) => Permission::findOrCreate($name, 'web'));
            $otherPermissions = $role->permissions()->whereNotIn('name', $menuPermissions)->get();
            $role->syncPermissions($otherPermissions->merge(
                $permissions->whereIn('name', $validated['permissions'] ?? [])
            ));
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('role-menus.index', ['role' => $role->id])->with('success', 'Akses menu role berhasil disimpan.');
    }
}
