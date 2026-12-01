@extends('layouts.app')

@section('title', 'Role Menu')

@section('content')
<div class="wrapper wrapper-content animated fadeInRight role-menu-page">
    <div class="ibox">
        <div class="ibox-title role-menu-heading"><h5>Hak Akses Menu</h5></div>
        <div class="ibox-content">
            @if($roles->isEmpty())
                <p class="text-muted">Belum ada role. Buat role terlebih dahulu.</p>
                <a class="btn btn-primary btn-sm" href="{{ route('roles.index') }}"><i class="fa fa-plus"></i> Master Role</a>
            @else
                <form method="GET" action="{{ route('role-menus.index') }}" class="role-picker-form">
                    <label for="rolePicker">Pilih role</label>
                    <select id="rolePicker" name="role" class="form-control" onchange="this.form.submit()">
                        @foreach($roles as $role)<option value="{{ $role->id }}" @selected($selectedRole?->id === $role->id)>{{ $role->name }}</option>@endforeach
                    </select>
                    <a class="btn btn-default" href="{{ route('roles.index') }}"><i class="fa fa-arrow-left"></i> Master role</a>
                </form>
                @if($selectedRole)
                    <p class="text-muted role-help">Pilih menu yang dapat dibuka oleh pengguna dengan role <strong>{{ $selectedRole->name }}</strong>. Menu turunan mengikuti modul induknya.</p>
                    <form method="POST" action="{{ route('role-menus.update', $selectedRole) }}" id="roleMenuForm">
                        @csrf
                        <ul class="role-tree-list">
                            @foreach($menus as $group => $items)
                                @php($groupKey = \Illuminate\Support\Str::slug($group))
                                <li class="role-tree-parent">
                                    <label class="role-tree-row role-tree-parent-row">
                                        <input type="checkbox" data-module-toggle="{{ $groupKey }}" aria-label="Pilih semua menu {{ $group }}">
                                        <i class="fa fa-folder-open-o role-tree-parent-icon" aria-hidden="true"></i>
                                        <strong>{{ $group }}</strong>
                                    </label>
                                    <ul class="role-tree-children">
                                        @foreach($items as $menu)
                                            <li>
                                                <label class="role-tree-row role-tree-child-row">
                                                    <input type="checkbox" name="permissions[]" value="{{ $menu['permission'] }}" data-module-child="{{ $groupKey }}" @checked($selectedRole->hasPermissionTo($menu['permission'], 'web'))>
                                                    <i class="fa {{ $menu['icon'] }} role-tree-menu-icon" aria-hidden="true"></i>
                                                    <span>{{ $menu['label'] }}</span>
                                                </label>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endforeach
                        </ul>
                        <div class="role-menu-footer">
                            <small class="text-muted">Akses pengguna merupakan gabungan menu dari semua role yang dimilikinya.</small>
                            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Simpan hak akses</button>
                        </div>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection

@section('scripts')@parent
<style>
.role-menu-page .role-menu-heading{display:block!important;min-height:48px;padding:14px 18px!important}.role-menu-page .role-menu-heading h5{float:none!important;display:block;margin:0!important;font-size:15px;line-height:20px}.role-picker-form{display:grid;grid-template-columns:110px minmax(220px,420px) auto;align-items:center;gap:12px;margin-bottom:16px}.role-picker-form label{margin:0}.role-picker-form .btn{justify-self:start}.role-help{margin:0 0 10px}.role-tree-list,.role-tree-children{margin:0;padding:0;list-style:none}.role-tree-parent{border-bottom:1px solid #eceeef}.role-tree-row{display:flex;align-items:center;gap:6px;min-height:42px;margin:0;padding:8px 2px;color:#676a6c;font-weight:700;cursor:pointer}.role-tree-row:hover{background:#f9fbfa}.role-tree-row input{width:14px;height:14px;flex:0 0 14px;margin:0 0 0 0;accent-color:#07966b}.role-tree-parent-icon,.role-tree-menu-icon{width:15px;text-align:center;color:#70797c}.role-tree-parent-row{border-bottom:1px solid #f0f1f2}.role-tree-children{margin-left:22px}.role-tree-children li{border-bottom:1px solid #f0f1f2}.role-tree-child-row{min-height:40px;padding-left:0;font-weight:600}.role-tree-child-row span{overflow-wrap:anywhere}.role-menu-footer{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-top:16px;padding-top:14px;border-top:1px solid #e8efeb}.role-menu-footer .btn{flex:0 0 auto}@media(max-width:600px){.role-picker-form{grid-template-columns:1fr;gap:7px}.role-picker-form .btn{width:100%}.role-tree-children{margin-left:15px}.role-menu-footer{align-items:stretch;flex-direction:column}.role-menu-footer .btn{width:100%}}
</style>
<script>
const updateModuleState=(key)=>{const parent=document.querySelector(`[data-module-toggle="${key}"]`);const children=[...document.querySelectorAll(`[data-module-child="${key}"]`)];parent.checked=children.length>0&&children.every((item)=>item.checked);};
document.querySelectorAll('[data-module-toggle]').forEach((parent)=>parent.addEventListener('change',()=>document.querySelectorAll(`[data-module-child="${parent.dataset.moduleToggle}"]`).forEach((child)=>child.checked=parent.checked)));
document.querySelectorAll('[data-module-child]').forEach((child)=>child.addEventListener('change',()=>updateModuleState(child.dataset.moduleChild)));
document.querySelectorAll('[data-module-toggle]').forEach((parent)=>updateModuleState(parent.dataset.moduleToggle));
</script>
@endsection
