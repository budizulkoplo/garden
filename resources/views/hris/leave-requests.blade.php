@extends('layouts.app')
@section('title', 'Pengajuan Izin')
@section('content')
<div class="wrapper wrapper-content animated fadeInRight hris-page">
    <div class="ibox"><div class="ibox-title hris-page-title"><div><h5>Pengajuan Izin</h5><small class="text-muted">Catat dan tinjau pengajuan izin, sakit, atau cuti.</small></div></div>
        <div class="ibox-content">
            <details class="hris-create-details"><summary><i class="fa fa-plus"></i> Catat pengajuan izin</summary><form method="POST" action="{{ route('hris.leave-requests.store') }}" enctype="multipart/form-data" class="hris-leave-form">@csrf
                <div class="form-group"><label>Pegawai</label><select name="employee_id" class="form-control" required><option value="">Pilih pegawai</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->employee_number }}</option>@endforeach</select></div>
                <div class="form-group"><label>Jenis</label><select name="leave_type" class="form-control" required><option value="permission">Izin</option><option value="sick">Sakit</option><option value="leave">Cuti</option></select></div>
                <div class="form-group"><label>Tanggal mulai</label><input type="date" name="start_date" class="form-control" required></div><div class="form-group"><label>Tanggal selesai</label><input type="date" name="end_date" class="form-control" required></div>
                <div class="form-group"><label>Alasan</label><input name="reason" class="form-control" maxlength="500" required></div><div class="form-group"><label>Lampiran (opsional)</label><input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf"></div>
                <button class="btn btn-primary" type="submit">Simpan pengajuan</button>
            </form></details>
            <div class="hris-request-list">@forelse($requests as $item)
                <article class="hris-request-card"><div class="hris-request-top"><div><strong>{{ $item->employee?->name ?? 'Pegawai dihapus' }}</strong><small>{{ $item->employee?->user?->companyUnit?->name ?? 'Unit belum ditautkan' }} · {{ $item->start_date->format('d/m/Y') }}@if($item->end_date->ne($item->start_date)) – {{ $item->end_date->format('d/m/Y') }}@endif</small></div><span class="label label-{{ $item->status === 'approved' ? 'success' : ($item->status === 'rejected' ? 'danger' : 'warning') }}">{{ ['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'][$item->status] ?? $item->status }}</span></div>
                    <div class="hris-request-details"><span>{{ ['permission'=>'Izin','sick'=>'Sakit','leave'=>'Cuti'][$item->leave_type] ?? $item->leave_type }}</span><span>{{ $item->reason }}</span>@if($item->attachment_path)<a href="{{ Storage::disk('public')->url($item->attachment_path) }}" target="_blank" rel="noopener">Lihat lampiran</a>@endif</div>
                    @if($item->status === 'pending')<div class="hris-request-actions"><form method="POST" action="{{ route('hris.leave-requests.review',$item) }}">@csrf<input type="hidden" name="status" value="approved"><button class="btn btn-success btn-sm" type="submit">Setujui</button></form><form method="POST" action="{{ route('hris.leave-requests.review',$item) }}">@csrf<input type="hidden" name="status" value="rejected"><button class="btn btn-warning btn-sm" type="submit">Tolak</button></form></div>@endif
                    <form method="POST" action="{{ route('hris.leave-requests.destroy',$item) }}" class="hris-delete-form" onsubmit="return confirm('Hapus pengajuan ini?')">@csrf @method('DELETE')<button class="btn btn-link btn-xs text-danger" type="submit">Hapus</button></form>
                </article>
            @empty<div class="hris-empty">Belum ada pengajuan izin.</div>@endforelse</div>
        </div>
    </div>
</div>
@endsection
@section('scripts')@parent
<style>
.hris-page-title{display:flex!important;align-items:center;justify-content:space-between;min-height:60px}.hris-page-title h5{float:none!important;margin:0 0 4px}.hris-page-title small{display:block}.hris-create-details{margin-bottom:18px;padding:14px;border:1px solid #dfebe4;border-radius:8px;background:#f7fbf8}.hris-create-details>summary{color:#07835f;font-weight:700;cursor:pointer}.hris-leave-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px;padding-top:14px;border-top:1px solid #e5eee8}.hris-leave-form .form-group{margin:0}.hris-leave-form button{align-self:end}.hris-request-list{display:grid;gap:10px}.hris-request-card{padding:14px;border:1px solid #e3ece6;border-radius:8px}.hris-request-top{display:flex;justify-content:space-between;gap:12px}.hris-request-top strong,.hris-request-top small{display:block}.hris-request-top strong{color:#174d3b}.hris-request-top small{margin-top:4px;color:#78877f}.hris-request-details{display:flex;flex-wrap:wrap;gap:8px 16px;margin:12px 0;color:#54675d;font-size:13px}.hris-request-actions{display:flex;gap:8px}.hris-request-actions form,.hris-delete-form{margin:0}.hris-empty{padding:32px;text-align:center;color:#718078;border:1px dashed #cbd9d1;border-radius:8px}@media(max-width:760px){.hris-leave-form{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:500px){.hris-leave-form{grid-template-columns:1fr}.hris-request-top{align-items:flex-start}.hris-request-details{flex-direction:column}}
</style>
@endsection
