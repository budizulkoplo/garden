@extends('layouts.app')
@section('title', 'Jadwal Kerja')
@section('content')
<div class="wrapper wrapper-content animated fadeInRight hris-page">
    <div class="ibox"><div class="ibox-title hris-page-title"><div><h5>Jadwal Kerja Pegawai</h5><small class="text-muted">Pilih shift per pegawai dan tanggal. Unit mengikuti akun pegawai.</small></div></div>
        <div class="ibox-content">
            <form method="GET" action="{{ route('hris.schedules.index') }}" class="hris-period-filter"><div class="form-group"><label>Bulan</label><select name="bulan" class="form-control">@foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $i=>$name)<option value="{{ $i+1 }}" @selected($month===$i+1)>{{ $name }}</option>@endforeach</select></div><div class="form-group"><label>Tahun</label><select name="tahun" class="form-control">@for($y=now()->year-2;$y<=now()->year+2;$y++)<option value="{{ $y }}" @selected($year===$y)>{{ $y }}</option>@endfor</select></div><button class="btn btn-primary" type="submit">Tampilkan</button></form>
            @if($shifts->isEmpty())<div class="alert alert-warning">Tambahkan jam kerja sebelum menyusun jadwal.</div>@endif
            <div class="hris-schedule-scroll"><table class="table table-bordered hris-schedule-table"><thead><tr><th class="employee-col">Pegawai / Unit</th>@foreach($days as $day)<th>{{ $day->day }}<small>{{ ['Min','Sen','Sel','Rab','Kam','Jum','Sab'][$day->dayOfWeek] }}</small></th>@endforeach</tr></thead><tbody>
                @forelse($employees as $employee)<tr><th class="employee-col"><strong>{{ $employee->name }}</strong><small>{{ $employee->user?->companyUnit?->name ?? 'Unit belum ditautkan' }}</small></th>@foreach($days as $day)@php($schedule=$schedules->get($employee->id.'_'.$day->toDateString()))<td><form method="POST" action="{{ route('hris.schedules.store', ['bulan'=>$month,'tahun'=>$year]) }}" class="schedule-cell">@csrf<input type="hidden" name="employee_id" value="{{ $employee->id }}"><input type="hidden" name="work_date" value="{{ $day->toDateString() }}"><input type="hidden" name="status" value="{{ $schedule?->status ?? 'scheduled' }}"><select name="work_shift_id" class="form-control schedule-shift" aria-label="{{ $employee->name }} tanggal {{ $day->day }}"><option value="">{{ $schedule?->status === 'off' ? 'Libur' : '—' }}</option>@foreach($shifts as $shift)<option value="{{ $shift->id }}" @selected($schedule?->work_shift_id===$shift->id)>{{ $shift->name }}</option>@endforeach</select></form></td>@endforeach</tr>@empty<tr><td colspan="{{ $days->count()+1 }}" class="text-center text-muted">Belum ada data pegawai aktif.</td>@endforelse
            </tbody></table></div>
        </div>
    </div>
</div>
@endsection
@section('scripts')@parent
<style>
.hris-period-filter{display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:16px}.hris-period-filter .form-group{width:180px;margin:0}.hris-schedule-scroll{overflow:auto;max-width:100%;border:1px solid #dfe8e3}.hris-schedule-table{width:max-content;min-width:100%;font-size:12px;margin:0}.hris-schedule-table th,.hris-schedule-table td{min-width:90px;padding:5px;text-align:center;vertical-align:middle}.hris-schedule-table thead th{position:sticky;top:0;background:#e9f5ef;z-index:2}.hris-schedule-table th small{display:block;color:#718078}.hris-schedule-table .employee-col{position:sticky;left:0;z-index:3;width:190px;min-width:190px;text-align:left;background:#fff}.hris-schedule-table thead .employee-col{background:#e9f5ef}.employee-col strong,.employee-col small{display:block;max-width:180px;overflow:hidden;text-overflow:ellipsis}.employee-col small{margin-top:3px;color:#78877f;font-weight:400}.schedule-cell{min-width:84px;margin:0}.schedule-shift{min-width:84px;height:30px;padding:3px 5px;font-size:11px}.hris-page-title{display:flex!important;align-items:center;justify-content:space-between;min-height:60px}.hris-page-title h5{float:none!important;margin:0 0 4px}.hris-page-title small{display:block}@media(max-width:600px){.hris-period-filter{align-items:stretch;flex-direction:column}.hris-period-filter .form-group,.hris-period-filter .btn{width:100%}}
</style>
<script>
document.querySelectorAll('.schedule-shift').forEach((select)=>select.addEventListener('change',()=>{const form=select.form;form.querySelector('[name="status"]').value=select.value?'scheduled':'off';form.submit()}));
</script>
@endsection
