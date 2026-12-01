@extends('layouts.app')
@section('title', 'Jam Kerja')
@section('content')
<div class="wrapper wrapper-content animated fadeInRight hris-page">
    <div class="ibox"><div class="ibox-title hris-page-title"><div><h5>Jam Kerja</h5><small class="text-muted">Atur shift yang akan dipakai pada jadwal pegawai.</small></div></div>
        <div class="ibox-content">
            <form method="POST" action="{{ route('hris.work-hours.store') }}" class="hris-inline-create">@csrf
                <div class="form-group"><label>Nama shift</label><input name="name" class="form-control" placeholder="Contoh: Pagi" maxlength="100" required></div>
                <div class="form-group"><label>Jam masuk</label><input name="start_time" type="time" class="form-control" required></div>
                <div class="form-group"><label>Jam pulang</label><input name="end_time" type="time" class="form-control" required></div>
                <button class="btn btn-primary" type="submit"><i class="fa fa-plus"></i> Tambah shift</button>
            </form>
            <div class="hris-record-list">
                @forelse($shifts as $shift)
                    <article class="hris-record-card"><div class="hris-record-title"><div><strong>{{ $shift->name }}</strong><small>{{ substr($shift->start_time,0,5) }} – {{ substr($shift->end_time,0,5) }}{{ $shift->end_time < $shift->start_time ? ' (lewat tengah malam)' : '' }}</small></div><span class="label label-{{ $shift->is_active ? 'success' : 'default' }}">{{ $shift->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
                        <details class="hris-record-edit"><summary>Ubah</summary><form method="POST" action="{{ route('hris.work-hours.update', $shift) }}" class="hris-edit-form">@csrf
                            <div class="form-group"><label>Nama shift</label><input name="name" class="form-control" value="{{ $shift->name }}" required></div><div class="form-group"><label>Jam masuk</label><input name="start_time" type="time" class="form-control" value="{{ substr($shift->start_time,0,5) }}" required></div><div class="form-group"><label>Jam pulang</label><input name="end_time" type="time" class="form-control" value="{{ substr($shift->end_time,0,5) }}" required></div><div class="form-group"><label>Status</label><select name="is_active" class="form-control"><option value="1" @selected($shift->is_active)>Aktif</option><option value="0" @selected(!$shift->is_active)>Nonaktif</option></select></div><button class="btn btn-primary" type="submit">Simpan</button>
                        </form></details>
                        <form method="POST" action="{{ route('hris.work-hours.destroy', $shift) }}" onsubmit="return confirm('Hapus shift {{ $shift->name }}?')">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger" type="submit"><i class="fa fa-trash"></i> Hapus</button></form>
                    </article>
                @empty <div class="hris-empty">Belum ada shift kerja.</div> @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')@parent
<style>
.hris-page-title{display:flex!important;align-items:center;justify-content:space-between;gap:12px;min-height:60px}.hris-page-title h5{float:none!important;margin:0 0 4px}.hris-page-title small{display:block}.hris-inline-create{display:grid;grid-template-columns:minmax(160px,1.5fr) repeat(2,minmax(130px,1fr)) auto;align-items:end;gap:12px;margin-bottom:18px;padding:16px;border:1px solid #dfebe4;border-radius:9px;background:#f7fbf8}.hris-inline-create .form-group{margin:0}.hris-record-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:12px}.hris-record-card{padding:15px;border:1px solid #e4ece7;border-radius:9px}.hris-record-title{display:flex;justify-content:space-between;gap:10px}.hris-record-title strong,.hris-record-title small{display:block}.hris-record-title strong{color:#174d3b}.hris-record-title small{margin-top:4px;color:#73847b}.hris-record-edit{margin:12px 0 4px;padding-top:10px;border-top:1px solid #edf2ef}.hris-record-edit summary{color:#07835f;cursor:pointer;font-weight:600}.hris-edit-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:12px 0}.hris-edit-form .form-group{margin:0}.hris-edit-form button{align-self:end}.hris-empty{grid-column:1/-1;padding:34px;text-align:center;color:#718078;border:1px dashed #cbd9d1;border-radius:8px}@media(max-width:700px){.hris-inline-create{grid-template-columns:1fr 1fr}.hris-inline-create .form-group:first-child,.hris-inline-create button{grid-column:1/-1}}@media(max-width:480px){.hris-inline-create{grid-template-columns:1fr}.hris-inline-create>*{grid-column:1!important}}
</style>
@endsection
