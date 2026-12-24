<?php

namespace App\Http\Controllers;

use App\Models\CompanyUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use RuntimeException;

class CompanyUnitController extends Controller
{
    public function index(): View
    {
        return view('company-units.index', [
            'units' => CompanyUnit::query()->withCount('users')->orderBy('name')->get(),
            'users' => User::query()->with(['companyUnit', 'roles'])->orderBy('name')->get(),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:company_units,name'],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_notification_phone' => ['nullable', 'string', 'max:50', 'regex:/^\+?[0-9\s().-]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
        ]);

        $code = Str::upper(Str::slug($validated['name']));
        if (CompanyUnit::query()->where('code', $code)->exists()) {
            $code = Str::limit($code, 32, '') . '-' . Str::upper(Str::random(6));
        }

        CompanyUnit::query()->create($validated + [
            'code' => $code ?: 'UNIT-' . Str::upper(Str::random(8)),
            'is_active' => true,
        ]);

        return back()->with('success', 'Unit toko berhasil ditambahkan.');
    }

    public function update(Request $request, CompanyUnit $companyUnit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('company_units', 'name')->ignore($companyUnit->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_notification_phone' => ['nullable', 'string', 'max:50', 'regex:/^\+?[0-9\s().-]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $logo = $validated['logo'] ?? null;
        unset($validated['logo']);

        $oldLogoPath = $companyUnit->logo_path;
        if ($logo) {
            $logoPath = $logo->storePublicly('company-units', 'public');
            if ($logoPath === false) {
                throw new RuntimeException('Logo unit gagal disimpan.');
            }

            $validated['logo_path'] = $logoPath;
        }

        $companyUnit->update($validated);

        if ($logo && $oldLogoPath && str_starts_with($oldLogoPath, 'company-units/')) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return back()->with('success', 'Data unit berhasil diperbarui.');
    }

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_unit_id' => ['required', 'integer', Rule::exists('company_units', 'id')->where('is_active', true)],
        ]);

        $request->session()->put('company_unit_id', (int) $validated['company_unit_id']);

        return redirect()->route('dashboard')->with('success', 'Unit aktif berhasil diganti.');
    }

    public function assignUser(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_system_admin, 422, 'Admin sistem tidak dapat diikat ke satu unit.');

        $validated = $request->validate([
            'company_unit_id' => ['required', 'integer', Rule::exists('company_units', 'id')->where('is_active', true)],
        ]);

        $user->update(['company_unit_id' => (int) $validated['company_unit_id']]);

        return back()->with('success', 'Akses unit pengguna berhasil diperbarui.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:5', 'confirmed'],
            'is_system_admin' => ['nullable', 'boolean'],
            'roles' => ['required_unless:is_system_admin,1', 'array', 'min:1'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'company_unit_id' => [
                'nullable',
                'required_unless:is_system_admin,1',
                'integer',
                Rule::exists('company_units', 'id')->where('is_active', true),
            ],
        ]);

        $isSystemAdmin = (bool) ($validated['is_system_admin'] ?? false);

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'company_unit_id' => $isSystemAdmin ? null : (int) $validated['company_unit_id'],
            'level' => $isSystemAdmin ? 'superadmin' : 'cashier',
            'is_active' => true,
            'is_system_admin' => $isSystemAdmin,
        ]);
        if (! $isSystemAdmin) {
            $user->syncRoles(Role::query()->where('guard_name', 'web')->whereIn('id', $validated['roles'] ?? [])->get());
        }

        return back()->with('success', $isSystemAdmin ? 'Akun admin sistem berhasil dibuat.' : 'Akun pengguna berhasil dibuat.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:5', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);

        $updates = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function syncUserRoles(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_system_admin, 422, 'Role menu tidak berlaku untuk admin sistem.');
        $validated = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
        ]);
        $user->syncRoles(Role::query()->where('guard_name', 'web')->whereIn('id', $validated['roles'] ?? [])->get());

        return back()->with('success', 'Role pengguna berhasil diperbarui.');
    }

    public function setSystemAdmin(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'is_system_admin' => ['required', 'boolean'],
            'company_unit_id' => [
                'nullable',
                'required_if:is_system_admin,0',
                'integer',
                Rule::exists('company_units', 'id')->where('is_active', true),
            ],
        ]);

        $makeSystemAdmin = (bool) $validated['is_system_admin'];

        if ($user->is_system_admin && ! $makeSystemAdmin) {
            $remainingAdmins = User::query()
                ->where('is_system_admin', true)
                ->whereKeyNot($user->id)
                ->count();

            abort_if($remainingAdmins === 0, 422, 'Admin sistem terakhir tidak dapat diubah menjadi pengguna unit.');
        }

        $user->update([
            'is_system_admin' => $makeSystemAdmin,
            'company_unit_id' => $makeSystemAdmin ? null : (int) $validated['company_unit_id'],
            'level' => $makeSystemAdmin ? 'superadmin' : 'cashier',
        ]);

        return back()->with('success', 'Hak akses pengguna berhasil diperbarui.');
    }
}
