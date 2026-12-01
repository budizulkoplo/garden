@extends('layouts.app')

@section('title', 'Data Pegawai')

@section('content')
<div class="wrapper wrapper-content animated fadeInRight hris-page">
    <div class="ibox">
        <div class="ibox-title hris-page-title"><div><h5>Pegawai</h5><small class="text-muted">Data kepegawaian dan tautan ke akun login Garden.</small></div><span class="label label-primary">{{ $employees->count() }} pegawai</span></div>
        <div class="ibox-content">
            <details class="employee-create">
                <summary><i class="fa fa-plus"></i> Tambah data pegawai</summary>
                <form method="POST" action="{{ route('hris.employees.store') }}" class="employee-form">@csrf
                    @include('hris._employee-form', ['employee' => null])
                    <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Simpan pegawai</button>
                </form>
            </details>

            <div class="employee-list">
                @forelse($employees as $employee)
                    <article class="employee-card">
                        <div class="employee-card-head">
                            <div class="employee-avatar"><i class="fa fa-user"></i></div>
                            <div class="employee-identity"><strong>{{ $employee->name }}</strong><small>{{ $employee->employee_number }}@if($employee->position) · {{ $employee->position }}@endif</small></div>
                            <span class="label label-{{ $employee->employment_status === 'active' ? 'success' : ($employee->employment_status === 'inactive' ? 'default' : 'warning') }}">{{ ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'resigned' => 'Keluar'][$employee->employment_status] ?? $employee->employment_status }}</span>
                        </div>
                        <div class="employee-meta">
                            <span><i class="fa fa-building-o"></i> {{ $employee->user?->companyUnit?->name ?? 'Unit mengikuti akun login' }}</span>
                            <span><i class="fa fa-link"></i> {{ $employee->user ? 'Akun: '.$employee->user->username : 'Belum ditautkan ke akun login' }}</span>
                            @if($employee->phone)<span><i class="fa fa-phone"></i> {{ $employee->phone }}</span>@endif
                            @if($employee->email)<span><i class="fa fa-envelope-o"></i> {{ $employee->email }}</span>@endif
                        </div>
                        <details class="employee-edit">
                            <summary><i class="fa fa-pencil"></i> Ubah data</summary>
                            <form method="POST" action="{{ route('hris.employees.update', $employee) }}" class="employee-form">@csrf
                                @include('hris._employee-form', ['employee' => $employee])
                                <button class="btn btn-primary" type="submit">Simpan perubahan</button>
                            </form>
                            <form method="POST" action="{{ route('hris.employees.destroy', $employee) }}" class="employee-delete" onsubmit="return confirm('Hapus data pegawai {{ $employee->name }}?')">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger" type="submit"><i class="fa fa-trash"></i> Hapus data pegawai</button></form>
                        </details>
                    </article>
                @empty
                    <div class="employee-empty"><i class="fa fa-id-card-o"></i><p>Belum ada data pegawai. Tambahkan pegawai untuk mulai menggunakan HRIS.</p></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')@parent
<style>
.hris-page .hris-page-title{display:flex!important;align-items:center;justify-content:space-between;gap:12px;min-height:60px}.hris-page .hris-page-title>div{min-width:0}.hris-page .hris-page-title h5{float:none!important;margin:0 0 4px}.hris-page .hris-page-title small{display:block;white-space:normal}.employee-create{margin:0 0 18px;padding:14px;border:1px solid #dfeae3;border-radius:8px;background:#f7fbf8}.employee-create>summary,.employee-edit>summary{color:#087f5b;font-weight:700;cursor:pointer}.employee-form{margin-top:14px;padding-top:14px;border-top:1px solid #e5eee8}.employee-form .form-group{margin-bottom:12px}.employee-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:12px}.employee-card{min-width:0;padding:15px;border:1px solid #e4ece7;border-radius:9px;background:#fff}.employee-card-head{display:flex;align-items:center;gap:10px}.employee-avatar{display:grid;place-items:center;width:38px;height:38px;flex:0 0 38px;border-radius:50%;background:#e7f5ee;color:#07835f}.employee-identity{min-width:0;flex:1}.employee-identity strong,.employee-identity small{display:block;overflow-wrap:anywhere}.employee-identity strong{color:#174d3b;font-size:15px}.employee-identity small{margin-top:3px;color:#829088}.employee-meta{display:grid;gap:6px;margin:14px 0;color:#5f7067;font-size:12px}.employee-meta i{width:16px;color:#07835f}.employee-edit{padding-top:10px;border-top:1px solid #edf2ef}.employee-delete{margin-top:8px}.employee-empty{grid-column:1/-1;padding:38px 16px;text-align:center;color:#718078;border:1px dashed #ccd9d1;border-radius:9px}.employee-empty i{font-size:30px;color:#48a27c}.employee-empty p{margin:10px 0 0}@media(max-width:600px){.hris-page .hris-page-title{align-items:flex-start}.employee-card{padding:12px}}
</style>
@endsection
