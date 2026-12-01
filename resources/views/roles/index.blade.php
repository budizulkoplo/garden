@extends('layouts.app')

@section('title', 'Master Role')

@section('content')
<div class="wrapper wrapper-content animated fadeInRight">
    <div class="row"><div class="col-lg-12">
        <div class="ibox"><div class="ibox-title role-master-heading"><h5>Master Role</h5><a class="btn btn-primary btn-sm" href="{{ route('role-menus.index') }}"><i class="fa fa-list"></i> Atur menu role</a></div>
            <div class="ibox-content"><p class="text-muted">Buat role sesuai fungsi kerja. Satu pengguna dapat memiliki beberapa role.</p>
                <form method="POST" action="{{ route('roles.store') }}" class="role-create-form">@csrf
                    <div class="form-group"><label for="newRoleName">Nama role</label><input id="newRoleName" name="name" class="form-control" maxlength="100" placeholder="Contoh: Kasir" required></div>
                    <button class="btn btn-primary" type="submit"><i class="fa fa-plus"></i> Tambah role</button>
                </form>
                <div class="role-list">
                @forelse($roles as $role)
                    <article class="role-card">
                        <form method="POST" action="{{ route('roles.update', $role) }}" class="role-name-form">@csrf
                            <div><input name="name" class="form-control" value="{{ $role->name }}" maxlength="100" aria-label="Nama role" required><small class="text-muted">{{ $role->users_count }} pengguna · {{ $role->permissions->whereIn('name', collect(config('garden_menus'))->pluck('permission'))->count() }} menu</small></div>
                            <button class="btn btn-default" type="submit">Simpan nama</button>
                        </form>
                        <div class="role-actions"><a class="btn btn-primary btn-sm" href="{{ route('role-menus.index', ['role' => $role->id]) }}"><i class="fa fa-list"></i> Atur menu</a>
                            @if(strtolower($role->name) !== 'admin')<form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Hapus role {{ $role->name }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit" @disabled($role->users_count > 0)><i class="fa fa-trash"></i> Hapus</button></form>@endif
                        </div>
                    </article>
                @empty <div class="role-empty">Belum ada role. Tambahkan role pertama di atas.</div> @endforelse
                </div>
            </div>
        </div>
    </div></div>
</div>
@endsection

@section('scripts')@parent
<style>
.role-master-heading{display:flex!important;align-items:center;justify-content:space-between;gap:12px;min-height:56px}.role-master-heading h5{float:none!important;margin:0!important;line-height:1.4}.role-create-form{display:grid;grid-template-columns:minmax(220px,1fr) auto;gap:12px;align-items:end;max-width:760px;padding:18px;margin:0 0 20px;background:#f6faf8;border:1px solid #e5eee9;border-radius:10px}.role-create-form .form-group{margin:0}.role-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:14px}.role-card{padding:16px;border:1px solid #e4ece7;border-radius:10px;background:#fff;box-shadow:0 4px 14px rgba(20,65,45,.04)}.role-name-form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:start}.role-name-form small{display:block;margin-top:7px}.role-actions{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:14px;padding-top:12px;border-top:1px solid #edf2ef}.role-actions form{margin:0}.role-empty{padding:32px;color:#718078;text-align:center;border:1px dashed #ccd9d1;border-radius:10px}@media(max-width:520px){.role-master-heading{align-items:flex-start!important;flex-direction:column}.role-master-heading .btn{width:100%}.role-create-form{grid-template-columns:1fr}.role-name-form{grid-template-columns:1fr}.role-actions{align-items:stretch;flex-direction:column}.role-actions>*{width:100%}.role-actions form button{width:100%}}
</style>
@endsection
