@extends('layouts.app')

@section('title', 'Unit & Pengguna')

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row"><div class="col-lg-12">
            <div class="ibox">
                <div class="ibox-title unit-list-heading">
                    <div><h5>Unit Toko</h5><small class="text-muted">Kelola profil, logo, dan akses unit Garden System.</small></div>
                    <button class="btn btn-primary btn-sm" type="button" data-open-modal="createUnitPanel"><i class="fa fa-plus"></i> Tambah unit</button>
                </div>
                <div class="ibox-content">
                    <div class="unit-card-grid">
                    @forelse ($units as $unit)
                        <article class="unit-card">
                            <div class="unit-card-identity">
                                <div class="unit-logo-frame">
                                    @if ($unit->logo_url)
                                        <img src="{{ $unit->logo_url }}" alt="Logo {{ $unit->name }}">
                                    @else
                                        <i class="fa fa-building-o" aria-hidden="true"></i>
                                    @endif
                                </div>
                                <div class="unit-card-name">
                                    <h4>{{ $unit->name }}</h4>
                                    <span class="text-muted">{{ $unit->code }}</span>
                                </div>
                            </div>
                            <div class="unit-card-meta">
                                <span><i class="fa fa-users"></i> {{ $unit->users_count }} pengguna</span>
                                <span class="label label-{{ $unit->is_active ? 'success' : 'default' }}">{{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </div>
                            @if ($unit->phone)<p class="unit-contact"><i class="fa fa-phone"></i> {{ $unit->phone }}</p>@endif
                            @if ($unit->whatsapp_notification_phone)<p class="unit-contact"><i class="fa fa-whatsapp"></i> Notifikasi WA: {{ $unit->whatsapp_notification_phone }}</p>@endif
                            @if ($unit->address)<p class="unit-address">{{ $unit->address }}</p>@endif
                            <div class="unit-card-actions">
                                @if ($unit->is_active)
                                    <form method="POST" action="{{ route('company-units.switch') }}">
                                        @csrf
                                        <input type="hidden" name="company_unit_id" value="{{ $unit->id }}">
                                        <button class="btn btn-primary btn-sm" type="submit"><i class="fa fa-check"></i> Gunakan unit</button>
                                    </form>
                                @else
                                    <span></span>
                                @endif
                            </div>
                            <button class="btn btn-default btn-sm unit-edit-trigger" type="button" data-open-modal="editUnitPanel{{ $unit->id }}"><i class="fa fa-pencil"></i> Ubah profil &amp; logo</button>
                            <div id="editUnitPanel{{ $unit->id }}" class="simple-modal-overlay" aria-hidden="true">
                                <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="editUnitTitle{{ $unit->id }}">
                                <form method="POST" action="{{ route('company-units.update', $unit) }}" enctype="multipart/form-data">
                                    @csrf
                                    <div class="simple-modal-head"><div><h4 id="editUnitTitle{{ $unit->id }}">Ubah unit toko</h4><p>Perbarui profil, status, dan logo unit.</p></div><button type="button" class="simple-modal-close" data-close-modal="editUnitPanel{{ $unit->id }}" aria-label="Tutup">&times;</button></div>
                                    <div class="simple-modal-body">
                                        <div class="form-group"><label for="unitName{{ $unit->id }}">Nama unit</label><input id="unitName{{ $unit->id }}" name="name" class="form-control" value="{{ $unit->name }}" maxlength="255" required></div>
                                        <div class="row">
                                            <div class="col-sm-6 form-group"><label for="unitPhone{{ $unit->id }}">Telepon</label><input id="unitPhone{{ $unit->id }}" name="phone" class="form-control" value="{{ $unit->phone }}" maxlength="50"></div>
                                            <div class="col-sm-6 form-group"><label for="unitEmail{{ $unit->id }}">Email</label><input id="unitEmail{{ $unit->id }}" name="email" type="email" class="form-control" value="{{ $unit->email }}" maxlength="255"></div>
                                        </div>
                                        <div class="form-group"><label for="unitWhatsapp{{ $unit->id }}">Nomor WhatsApp tujuan notifikasi</label><input id="unitWhatsapp{{ $unit->id }}" name="whatsapp_notification_phone" type="tel" class="form-control" value="{{ $unit->whatsapp_notification_phone }}" maxlength="50" placeholder="6281234567890"><small class="text-muted">Gunakan kode negara, tanpa tanda + lebih disarankan.</small></div>
                                        <div class="form-group"><label for="unitAddress{{ $unit->id }}">Alamat</label><textarea id="unitAddress{{ $unit->id }}" name="address" class="form-control" rows="2">{{ $unit->address }}</textarea></div>
                                        <div class="form-group"><label for="unitStatus{{ $unit->id }}">Status</label><select id="unitStatus{{ $unit->id }}" name="is_active" class="form-control"><option value="1" @selected($unit->is_active)>Aktif</option><option value="0" @selected(! $unit->is_active)>Nonaktif</option></select></div>
                                        <div class="form-group">
                                            <label for="unitLogo{{ $unit->id }}">Logo toko (JPG, PNG, atau WebP; maksimal 2 MB)</label>
                                            <input id="unitLogo{{ $unit->id }}" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp" class="form-control">
                                        </div>
                                    </div>
                                    <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="editUnitPanel{{ $unit->id }}">Batal</button><button class="btn btn-primary" type="submit">Simpan perubahan</button></div>
                                </form>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="unit-empty-state"><i class="fa fa-building-o"></i><p>Belum ada unit toko. Tambahkan unit pertama untuk mulai mengelola transaksi.</p></div>
                    @endforelse
                    </div>
                </div>
            </div>
        </div></div>

        <div id="createUnitPanel" class="simple-modal-overlay" aria-hidden="true">
            <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="createUnitTitle">
                <form method="POST" action="{{ route('company-units.store') }}">
                    @csrf
                    <div class="simple-modal-head"><div><h4 id="createUnitTitle">Tambah unit toko</h4><p>Tambahkan profil unit baru ke Garden System.</p></div><button type="button" class="simple-modal-close" data-close-modal="createUnitPanel" aria-label="Tutup">&times;</button></div>
                    <div class="simple-modal-body">
                        <div class="form-group"><label for="newUnitName">Nama unit</label><input id="newUnitName" name="name" class="form-control" maxlength="255" required placeholder="Nama unit baru"></div>
                        <div class="row">
                            <div class="col-sm-6 form-group"><label for="newUnitPhone">Telepon</label><input id="newUnitPhone" name="phone" class="form-control" maxlength="50"></div>
                            <div class="col-sm-6 form-group"><label for="newUnitEmail">Email</label><input id="newUnitEmail" name="email" type="email" class="form-control" maxlength="255"></div>
                        </div>
                        <div class="form-group"><label for="newUnitWhatsapp">Nomor WhatsApp tujuan notifikasi</label><input id="newUnitWhatsapp" name="whatsapp_notification_phone" type="tel" class="form-control" maxlength="50" placeholder="6281234567890"><small class="text-muted">Gunakan kode negara, tanpa tanda + lebih disarankan.</small></div>
                        <div class="form-group"><label for="newUnitAddress">Alamat</label><textarea id="newUnitAddress" name="address" class="form-control" rows="2"></textarea></div>
                    </div>
                    <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="createUnitPanel">Batal</button><button class="btn btn-primary" type="submit">Tambah unit</button></div>
                </form>
            </div>
        </div>

        <div class="row user-admin-grid">
            <div class="col-lg-4"><div class="ibox user-create-card">
                <div class="ibox-title"><div><h5>Tambah pengguna</h5><small class="text-muted">Pilih satu atau beberapa role.</small></div></div>
                <div class="ibox-content"><form method="POST" action="{{ route('users.store') }}">@csrf
                    <div class="form-group"><label>Nama</label><input name="name" class="form-control" maxlength="255" required></div>
                    <div class="form-group"><label>Username</label><input name="username" class="form-control" autocomplete="off" maxlength="255" required></div>
                    <div class="form-group"><label>Email</label><input name="email" type="email" class="form-control"></div>
                    <div class="form-group"><label>Unit</label><select name="company_unit_id" id="newUserUnit" class="form-control" required>@foreach ($units->where('is_active', true) as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select></div>
                    <div class="user-role-picker" id="newUserRoles"><strong>Role pengguna</strong>@forelse($roles as $role)<label><input type="checkbox" name="roles[]" value="{{ $role->id }}"> {{ $role->name }}</label>@empty<small class="text-muted">Buat role dari menu Master Role.</small>@endforelse</div>
                    <div class="checkbox"><label><input type="checkbox" name="is_system_admin" value="1" id="newUserSystemAdmin"> Admin sistem (akses seluruh unit)</label></div>
                    <div class="form-group"><label>Password baru (minimal 5 karakter)</label><input name="password" type="password" class="form-control" minlength="5" autocomplete="new-password" required></div>
                    <div class="form-group"><label>Ulangi password</label><input name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required></div>
                    <button class="btn btn-primary btn-block" type="submit"><i class="fa fa-user-plus"></i> Buat akun</button>
                </form></div>
            </div></div>
            <div class="col-lg-8"><div class="ibox">
                <div class="ibox-title"><div><h5>Pengguna &amp; hak akses</h5><small class="text-muted">Unit dan role dapat dikelola terpisah untuk setiap pengguna.</small></div></div>
                <div class="ibox-content"><div class="managed-user-list">
                    @forelse ($users as $user)
                        <article class="managed-user-card">
                            <div class="managed-user-heading">
                                <div class="managed-user-avatar"><i class="fa fa-user"></i></div>
                                <div class="managed-user-info"><strong>{{ $user->name }}</strong><small>{{ $user->username }}@if($user->email) · {{ $user->email }}@endif</small></div>
                                <div class="managed-user-badges">
                                    @if($user->is_system_admin)<span class="label label-primary">Admin sistem</span>@endif
                                    <span class="label label-{{ $user->is_active ? 'success' : 'default' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </div>
                                <button class="btn btn-info btn-sm managed-user-edit" type="button" data-open-modal="editUserPanel{{ $user->id }}"><i class="fa fa-pencil"></i> Edit data pengguna</button>
                            </div>
                            <div id="editUserPanel{{ $user->id }}" class="simple-modal-overlay" aria-hidden="true">
                                <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="editUserTitle{{ $user->id }}">
                                    <form method="POST" action="{{ route('users.update', $user) }}">
                                        @csrf
                                        <div class="simple-modal-head"><div><h4 id="editUserTitle{{ $user->id }}">Edit data pengguna</h4><p>Perbarui identitas dan status akun pengguna.</p></div><button type="button" class="simple-modal-close" data-close-modal="editUserPanel{{ $user->id }}" aria-label="Tutup">&times;</button></div>
                                        <div class="simple-modal-body">
                                            <div class="row">
                                                <div class="col-sm-6 form-group"><label for="editUserName{{ $user->id }}">Nama</label><input id="editUserName{{ $user->id }}" name="name" class="form-control" value="{{ $user->name }}" maxlength="255" required></div>
                                                <div class="col-sm-6 form-group"><label for="editUserUsername{{ $user->id }}">Username</label><input id="editUserUsername{{ $user->id }}" name="username" class="form-control" value="{{ $user->username }}" maxlength="255" required></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-sm-6 form-group"><label for="editUserEmail{{ $user->id }}">Email</label><input id="editUserEmail{{ $user->id }}" name="email" type="email" class="form-control" value="{{ $user->email }}"></div>
                                                <div class="col-sm-6 form-group"><label for="editUserPhone{{ $user->id }}">Nomor telepon</label><input id="editUserPhone{{ $user->id }}" name="phone" class="form-control" value="{{ $user->phone }}" maxlength="30"></div>
                                            </div>
                                            <div class="form-group"><label for="editUserStatus{{ $user->id }}">Status akun</label><select id="editUserStatus{{ $user->id }}" name="is_active" class="form-control" required><option value="1" @selected($user->is_active)>Aktif</option><option value="0" @selected(! $user->is_active)>Nonaktif</option></select></div>
                                            <div class="row">
                                                <div class="col-sm-6 form-group"><label for="editUserPassword{{ $user->id }}">Password baru</label><input id="editUserPassword{{ $user->id }}" name="password" type="password" class="form-control" minlength="5" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah"></div>
                                                <div class="col-sm-6 form-group"><label for="editUserPasswordConfirmation{{ $user->id }}">Ulangi password baru</label><input id="editUserPasswordConfirmation{{ $user->id }}" name="password_confirmation" type="password" class="form-control" minlength="5" autocomplete="new-password"></div>
                                            </div>
                                        </div>
                                        <div class="simple-modal-footer"><button type="button" class="btn btn-default" data-close-modal="editUserPanel{{ $user->id }}">Batal</button><button class="btn btn-primary" type="submit">Simpan perubahan</button></div>
                                    </form>
                                </div>
                            </div>
                            @if ($user->is_system_admin)
                                <div class="managed-user-section">
                                    <span class="section-label">Kembalikan ke pengguna unit</span>
                                    <form method="POST" action="{{ route('users.system-admin', $user) }}" class="user-access-form">@csrf<input type="hidden" name="is_system_admin" value="0"><select name="company_unit_id" class="form-control" required>@foreach ($units->where('is_active', true) as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach</select><button class="btn btn-warning" type="submit"><i class="fa fa-users"></i> Jadikan user unit</button></form>
                                </div>
                            @else
                                <div class="managed-user-section"><span class="section-label"><i class="fa fa-building-o"></i> Unit aktif</span><form method="POST" action="{{ route('users.assign', $user) }}" class="user-access-form">@csrf<select name="company_unit_id" class="form-control" required>@foreach ($units->where('is_active', true) as $unit)<option value="{{ $unit->id }}" @selected($user->company_unit_id === $unit->id)>{{ $unit->name }}</option>@endforeach</select><button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Simpan unit</button></form></div>
                                <form method="POST" action="{{ route('users.roles', $user) }}" class="managed-user-section">@csrf<span class="section-label"><i class="fa fa-shield"></i> Role &amp; menu</span><div class="user-role-picker compact">@forelse($roles as $role)<label><input type="checkbox" name="roles[]" value="{{ $role->id }}" @checked($user->roles->contains('id', $role->id))> {{ $role->name }}</label>@empty<small class="text-muted">Belum ada role.</small>@endforelse</div><div class="managed-user-section-actions"><button class="btn btn-success btn-sm" type="submit"><i class="fa fa-save"></i> Simpan role</button></div></form>
                                <form method="POST" action="{{ route('users.system-admin', $user) }}" class="managed-admin-section">@csrf<input type="hidden" name="is_system_admin" value="1"><button class="btn btn-warning btn-sm" type="submit"><i class="fa fa-key"></i> Jadikan admin sistem</button></form>
                            @endif
                        </article>
                    @empty <div class="user-list-empty"><i class="fa fa-users"></i><p>Belum ada pengguna.</p></div> @endforelse
                </div></div>
            </div></div>
        </div>
    </div>
@endsection

@section('styles')
    <style>
        .unit-list-heading,.unit-card-identity,.unit-card-meta,.unit-card-actions { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .unit-list-heading > div { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
        .unit-list-heading h5 { display:block; float:none; margin:0; }
        .unit-list-heading > div > small { display:block; }
        .unit-card-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:16px; }
        .unit-card { min-width:0; padding:18px; border:1px solid #e6eee9; border-radius:10px; background:#fff; box-shadow:0 3px 12px rgba(17,70,50,.05); }
        .unit-card-identity { justify-content:flex-start; min-width:0; }
        .unit-logo-frame { display:flex; flex:0 0 64px; align-items:center; justify-content:center; width:64px; height:64px; overflow:hidden; border:1px solid #e5eee9; border-radius:10px; background:linear-gradient(145deg,#fff 0%,#edf7f1 100%); color:#087f5b; font-size:26px; }
        .unit-logo-frame img { width:100%; height:100%; object-fit:contain; padding:3px; filter:drop-shadow(0 2px 3px rgba(16,74,57,.16)); }
        .unit-card-name { min-width:0; }
        .unit-card-name h4 { margin:0 0 5px; overflow-wrap:anywhere; color:#164e3b; font-weight:700; }
        .unit-card-meta { margin:16px 0 12px; }
        .unit-card-meta > span:first-child { color:#64766d; font-size:12px; }
        .unit-contact,.unit-address { color:#60736a; overflow-wrap:anywhere; }
        .unit-address { min-height:20px; }
        .unit-card-actions { padding-top:12px; border-top:1px solid #edf2ef; }
        .unit-card-actions form { margin:0; }
        .unit-edit-trigger { margin-top:12px; }
        .unit-empty-state { grid-column:1/-1; padding:48px 20px; color:#7b8b83; text-align:center; }
        .unit-empty-state i { color:#46a17a; font-size:34px; }
        .user-access-form { display:flex; flex-wrap:wrap; align-items:center; gap:6px; }
        .user-access-form select { flex:1 1 150px; }
        .user-admin-grid .ibox-title { display:flex; justify-content:space-between; align-items:center; gap:12px; min-height:62px; }
        .user-admin-grid .ibox-title h5 { margin:0 0 4px; }
        .user-role-picker { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 16px; padding:12px; border:1px solid #e6eee9; border-radius:9px; background:#f8fbf9; }
        .user-role-picker strong { flex:0 0 100%; color:#254337; }
        .user-role-picker label { display:inline-flex; align-items:center; gap:6px; margin:0; padding:7px 10px; border:1px solid #e2ebe5; border-radius:7px; background:white; cursor:pointer; }
        .user-role-picker input { accent-color:#00966c; }
        .user-role-picker.compact { margin:8px 0; padding:0; border:0; background:transparent; }
        .user-role-picker.compact label { font-size:12px; }
        .managed-user-list { display:grid; gap:12px; }
        .managed-user-card { min-width:0; padding:16px; border:1px solid #e4ece7; border-radius:10px; background:#fff; box-shadow:0 3px 12px rgba(17,70,50,.04); }
        .managed-user-heading { display:grid; grid-template-columns:38px minmax(180px,1fr) auto auto; align-items:center; gap:11px; margin-bottom:14px; }
        .managed-user-info { min-width:0; }
        .managed-user-heading strong,.managed-user-heading small { display:block; overflow-wrap:anywhere; }
        .managed-user-heading strong { color:#174d3b; font-size:15px; }
        .managed-user-heading small { margin-top:3px; color:#829088; }
        .managed-user-badges { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:5px; }
        .managed-user-badges .label { padding:5px 8px; border-radius:10px; }
        .managed-user-edit { border:0; background:#1677a8; color:#fff; box-shadow:0 2px 6px rgba(22,119,168,.18); }
        .managed-user-edit:hover,.managed-user-edit:focus { background:#105f88; color:#fff; }
        .managed-user-avatar { display:grid; place-items:center; width:38px; height:38px; flex:0 0 38px; border-radius:50%; background:#e9f6f0; color:#07835f; }
        .managed-user-section { margin-top:12px; padding:12px; border:1px solid #edf2ef; border-radius:8px; background:#fafcfb; }
        .section-label { display:flex; align-items:center; gap:6px; margin-bottom:7px; color:#61736a; font-size:12px; font-weight:700; }
        .section-label i { color:#07835f; }
        .managed-user-section-actions { display:flex; justify-content:flex-end; align-items:center; gap:8px; }
        .managed-admin-section { margin-top:8px; text-align:right; }
        .btn-warning { border-color:#d88a10; background:#d88a10; color:#fff; }
        .btn-warning:hover,.btn-warning:focus { border-color:#b96f08; background:#b96f08; color:#fff; }
        .btn-success { border-color:#07835f; background:#07835f; }
        .btn-success:hover,.btn-success:focus { border-color:#05684b; background:#05684b; }
        .btn-primary { border-color:#087f5b; background:#087f5b; }
        .btn-primary:hover,.btn-primary:focus { border-color:#066647; background:#066647; }
        .user-list-empty { padding:38px 20px; color:#718078; text-align:center; }
        .user-list-empty i { color:#48a27c; font-size:30px; }
        @media (max-width:600px) {
            .unit-list-heading { align-items:flex-start; flex-direction:column; }
            .unit-card-grid { grid-template-columns:1fr; }
            .user-access-form { align-items:stretch; flex-direction:column; }
            .managed-user-heading { grid-template-columns:38px minmax(0,1fr); align-items:flex-start; }
            .managed-user-badges { grid-column:2; justify-content:flex-start; }
            .managed-user-edit { grid-column:2; width:100%; }
            .managed-user-card { padding:13px; }
            .managed-user-section-actions,.managed-admin-section { text-align:center; }
            .managed-user-section-actions .btn,.managed-admin-section .btn { width:100%; }
        }
    </style>
@endsection

@section('scripts')
    @parent
    <script>
        (function () {
            const checkbox = document.getElementById('newUserSystemAdmin');
            const unitSelect = document.getElementById('newUserUnit');
            const roles = document.querySelectorAll('#newUserRoles input');
            if (!checkbox || !unitSelect) return;
            checkbox.addEventListener('change', function () {
                unitSelect.disabled = checkbox.checked;
                unitSelect.required = !checkbox.checked;
                roles.forEach((role) => { role.disabled = checkbox.checked; role.required = false; });
            });
        }());
    </script>
@endsection
