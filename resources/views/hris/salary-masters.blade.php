@extends('layouts.app')
@section('title', 'Master Gaji')
@section('content')
<div class="wrapper wrapper-content animated fadeInRight hris-page">
    <div class="ibox"><div class="ibox-title hris-page-title"><div><h5>Master Gaji Pegawai</h5><small class="text-muted">Setiap perubahan membuat riwayat baru berdasarkan tanggal aktif.</small></div></div>
        <div class="ibox-content">
            <details class="salary-create"><summary><i class="fa fa-plus"></i> Tambah riwayat gaji</summary><form method="POST" action="{{ route('hris.salary-masters.store') }}" class="salary-form">@csrf
                <div class="form-group salary-employee"><label>Pegawai</label><select name="employee_id" class="form-control" required><option value="">Pilih pegawai</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->employee_number }}</option>@endforeach</select></div>
                @include('hris._salary-fields',['salary'=>null])
                <button class="btn btn-primary" type="submit">Simpan master gaji</button>
            </form></details>
            <div class="salary-history-list">
                @forelse($salaryMasters as $salary)
                    <article class="salary-history-card">
                        <div class="salary-history-head"><div><strong>{{ $salary->employee?->name ?? 'Pegawai dihapus' }}</strong><small>{{ $salary->employee?->employee_number }} · {{ $salary->employee?->user?->companyUnit?->name ?? 'Unit mengikuti akun login' }} · Aktif {{ $salary->effective_date->format('d/m/Y') }}</small></div><span class="label label-{{ $salary->is_verified ? 'success' : 'warning' }}">{{ $salary->is_verified ? 'Terverifikasi' : 'Belum verifikasi' }}</span></div>
                        <div class="salary-summary"><span>Pokok <b>Rp {{ number_format($salary->base_salary,0,',','.') }}</b></span><span>Tunjangan <b>Rp {{ number_format($salary->tenure_allowance+$salary->communication_allowance+$salary->transport_allowance+$salary->meal_allowance+$salary->insurance_allowance+$salary->position_allowance,0,',','.') }}</b></span><span>Pot. asuransi <b>Rp {{ number_format($salary->insurance_deduction,0,',','.') }}</b></span></div>
                        <details class="salary-edit"><summary>Ubah riwayat</summary><form method="POST" action="{{ route('hris.salary-masters.update',$salary) }}" class="salary-form">@csrf @include('hris._salary-fields',['salary'=>$salary])<button class="btn btn-primary" type="submit">Simpan perubahan</button></form></details>
                        <form method="POST" action="{{ route('hris.salary-masters.destroy',$salary) }}" onsubmit="return confirm('Hapus riwayat gaji ini?')">@csrf @method('DELETE')<button class="btn btn-link btn-xs text-danger" type="submit">Hapus riwayat</button></form>
                    </article>
                @empty<div class="hris-empty">Belum ada master gaji pegawai.</div>@endforelse
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')@parent
<style>
.hris-page-title{display:flex!important;align-items:center;justify-content:space-between;min-height:60px}.hris-page-title h5{float:none!important;margin:0 0 4px}.hris-page-title small{display:block}.salary-create{margin-bottom:18px;padding:14px;border:1px solid #dfebe4;border-radius:8px;background:#f7fbf8}.salary-create>summary,.salary-edit>summary{color:#07835f;font-weight:700;cursor:pointer}.salary-form{margin-top:12px}.salary-employee{max-width:420px}.salary-fields{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.salary-fields .form-group{margin:0}.salary-fields .salary-notes{grid-column:span 2}.salary-form>button{margin-top:12px}.salary-history-list{display:grid;gap:10px}.salary-history-card{padding:14px;border:1px solid #e3ece6;border-radius:8px}.salary-history-head{display:flex;justify-content:space-between;gap:10px}.salary-history-head strong,.salary-history-head small{display:block}.salary-history-head strong{color:#174d3b}.salary-history-head small{margin-top:4px;color:#7d8a83}.salary-summary{display:flex;flex-wrap:wrap;gap:8px 18px;margin:12px 0;color:#66766e;font-size:12px}.salary-summary b{color:#28483a}.salary-edit{padding-top:10px;border-top:1px solid #edf2ef}.salary-edit>summary{font-size:12px}.hris-empty{padding:32px;text-align:center;color:#718078;border:1px dashed #cbd9d1;border-radius:8px}@media(max-width:800px){.salary-fields{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:500px){.salary-fields{grid-template-columns:1fr}.salary-fields .salary-notes{grid-column:auto}.salary-history-head{align-items:flex-start}}
</style>
@endsection
